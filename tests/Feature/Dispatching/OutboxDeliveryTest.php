<?php

declare(strict_types=1);

namespace Tests\Feature\Dispatching;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Queue;
use Modules\Dispatching\Application\Actions\AttemptDeliveryAction;
use Modules\Dispatching\Application\Actions\QueueMessageAction;
use Modules\Dispatching\Domain\Contracts\MessageTransportInterface;
use Modules\Dispatching\Domain\Enums\OutboxMessageStatus;
use Modules\Dispatching\Domain\Exceptions\DeliveryFailedException;
use Modules\Dispatching\Infrastructure\FakeMessageTransport;
use Modules\Dispatching\Infrastructure\LoggingTransportDecorator;
use Modules\Dispatching\Jobs\DeliverOutboxMessage;
use Modules\Dispatching\Models\OutboxAttempt;
use Modules\Dispatching\Models\OutboxMessage;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class OutboxDeliveryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApprovalStep::query()->create(['order' => 1, 'name' => 'Technical review', 'required_role' => UserRole::AdminLevel1]);
        ApprovalStep::query()->create(['order' => 2, 'name' => 'Final approval', 'required_role' => UserRole::AdminLevel2]);
    }

    private function fakeTransport(FakeMessageTransport $fake): void
    {
        $this->app->instance(MessageTransportInterface::class, new LoggingTransportDecorator($fake));
    }

    /**
     * Runs the job's delivery attempt directly, the way a real queue worker
     * would — the point of Queue::fake() below is to stop it running
     * *synchronously inside the enqueueing HTTP request*, which is a
     * `sync`-queue-only artifact (this test suite's env) that a real async
     * worker process never has: the worker's own exception handling
     * absorbs a failed attempt, it never touches the original request.
     */
    private function runQueuedDelivery(int $outboxMessageId): void
    {
        try {
            app(AttemptDeliveryAction::class)->handle($outboxMessageId);
        } catch (DeliveryFailedException) {
            // Expected on a failing attempt — recorded already, rethrown
            // only so the job's own $tries/backoff() can react to it.
        }
    }

    public function test_full_chain_creates_dispatches_and_delivers_the_outbox_message(): void
    {
        $this->fakeTransport((new FakeMessageTransport)->alwaysSucceeds());

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();

        $this->assertSame(1, OutboxMessage::query()->count());
        $message = OutboxMessage::first();
        $this->assertSame("ticket:{$ticket->id}", $message->idempotency_key);
        $this->assertSame('ticket', $message->reference_type);
        $this->assertSame((string) $ticket->id, $message->reference_id);
        $this->assertSame(OutboxMessageStatus::Delivered, $message->status);
        $this->assertSame(1, OutboxAttempt::query()->count());

        $ticket->refresh();
        $this->assertSame(TicketStatus::Dispatched, $ticket->status);
    }

    public function test_a_failed_delivery_marks_the_ticket_dispatch_failed_and_schedules_a_retry(): void
    {
        $this->fakeTransport((new FakeMessageTransport)->alwaysFails());
        Queue::fake([DeliverOutboxMessage::class]);

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();

        Queue::assertPushed(DeliverOutboxMessage::class);
        $message = OutboxMessage::first();
        $this->runQueuedDelivery($message->id);

        $message->refresh();
        $this->assertSame(OutboxMessageStatus::Pending, $message->status);
        $this->assertSame(1, $message->attempt_count);
        $this->assertNotNull($message->next_attempt_at);
        $this->assertTrue($message->next_attempt_at->between(now()->addMinutes(55), now()->addMinutes(65)));
        $this->assertSame(1, OutboxAttempt::query()->count());

        $ticket->refresh();
        $this->assertSame(TicketStatus::DispatchFailed, $ticket->status);
    }

    public function test_retry_pending_command_requeues_and_delivers_a_due_message_after_the_transport_recovers(): void
    {
        $fake = (new FakeMessageTransport)->alwaysFails();
        $this->fakeTransport($fake);
        Queue::fake([DeliverOutboxMessage::class]);

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();
        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();

        $message = OutboxMessage::first();
        $this->runQueuedDelivery($message->id);
        $message->refresh();
        $this->assertSame(1, $message->attempt_count);

        // Simulate the hour passing and the external service recovering.
        $message->forceFill(['next_attempt_at' => now()->subMinute()])->save();
        $fake->alwaysSucceeds();

        $this->artisan('outbox:retry-pending')->assertSuccessful();
        Queue::assertPushed(DeliverOutboxMessage::class, 2);

        // The scheduler only re-queues; run the job it queued, same as above.
        $this->runQueuedDelivery($message->id);

        $message->refresh();
        $this->assertSame(OutboxMessageStatus::Delivered, $message->status);
        $this->assertSame(2, OutboxAttempt::query()->count());

        $ticket->refresh();
        $this->assertSame(TicketStatus::Dispatched, $ticket->status);
    }

    public function test_the_same_idempotency_key_never_produces_two_outbox_messages(): void
    {
        Queue::fake([DeliverOutboxMessage::class]);

        $action = app(QueueMessageAction::class);
        $action->handle('ticket:999', ['x' => 1], 'ticket', '999');
        $action->handle('ticket:999', ['x' => 1], 'ticket', '999');

        $this->assertSame(1, OutboxMessage::query()->where('idempotency_key', 'ticket:999')->count());
    }

    public function test_deliver_now_forces_an_immediate_attempt_without_waiting_for_next_attempt_at(): void
    {
        $fake = (new FakeMessageTransport)->alwaysFails();
        $this->fakeTransport($fake);
        Queue::fake([DeliverOutboxMessage::class]);

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();
        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();

        $message = OutboxMessage::first();
        $this->runQueuedDelivery($message->id);
        $message->refresh();
        $this->assertSame(1, $message->attempt_count);

        $fake->alwaysSucceeds();
        $this->artisan("outbox:deliver-now {$message->id}")->assertSuccessful();

        $this->assertSame(OutboxMessageStatus::Delivered, $message->fresh()->status);
    }
}
