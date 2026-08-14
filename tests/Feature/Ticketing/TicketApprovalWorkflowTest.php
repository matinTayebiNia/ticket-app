<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Modules\Ticketing\Domain\Enums\TicketLogAction;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Domain\Events\TicketFullyApproved;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Modules\Ticketing\Models\TicketLog;
use Tests\TestCase;

final class TicketApprovalWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private function seedTwoSteps(): void
    {
        ApprovalStep::query()->create(['order' => 1, 'name' => 'Technical review', 'required_role' => UserRole::AdminLevel1]);
        ApprovalStep::query()->create(['order' => 2, 'name' => 'Final approval', 'required_role' => UserRole::AdminLevel2]);
    }

    public function test_the_chain_reaches_dispatching_only_after_both_levels_approve(): void
    {
        Event::fake([TicketFullyApproved::class]);
        $this->seedTwoSteps();

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Pending, $ticket->status);
        $this->assertSame(2, $ticket->current_step_order);
        Event::assertNotDispatched(TicketFullyApproved::class);

        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Dispatching, $ticket->status);
        Event::assertDispatched(TicketFullyApproved::class);
    }

    public function test_adding_a_third_step_via_seeder_extends_the_chain_with_no_code_change(): void
    {
        Event::fake([TicketFullyApproved::class]);
        $this->seedTwoSteps();
        // The claim under test: one more row, zero PHP changes.
        ApprovalStep::query()->create(['order' => 3, 'name' => 'Director sign-off', 'required_role' => UserRole::AdminLevel2]);

        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Pending, $ticket->status, 'must not dispatch until the 3rd step also approves');
        $this->assertSame(3, $ticket->current_step_order);
        Event::assertNotDispatched(TicketFullyApproved::class);

        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $ticket->refresh();
        $this->assertSame(TicketStatus::Dispatching, $ticket->status);
        Event::assertDispatched(TicketFullyApproved::class);
    }

    public function test_a_plain_user_cannot_approve(): void
    {
        $this->seedTwoSteps();
        $ticket = Ticket::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)
            ->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")
            ->assertForbidden();
    }

    public function test_level_2_cannot_approve_a_ticket_still_awaiting_level_1(): void
    {
        $this->seedTwoSteps();
        $ticket = Ticket::factory()->create(); // current_step_order = 1
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level2)
            ->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")
            ->assertForbidden();

        $this->assertSame(1, $ticket->fresh()->current_step_order);
    }

    public function test_double_approval_of_the_same_step_is_rejected_by_the_unique_index(): void
    {
        $this->seedTwoSteps();
        $ticket = Ticket::factory()->create();
        $step = ApprovalStep::query()->where('order', 1)->firstOrFail();

        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'sequence' => 1,
            'action' => TicketLogAction::Approved,
            'approval_step_id' => $step->id,
            'occurred_at' => now(),
            'approval_dedup_key' => "{$ticket->id}:{$step->id}",
        ]);

        $this->expectException(UniqueConstraintViolationException::class);

        TicketLog::query()->create([
            'ticket_id' => $ticket->id,
            'sequence' => 2,
            'action' => TicketLogAction::Approved,
            'approval_step_id' => $step->id,
            'occurred_at' => now(),
            'approval_dedup_key' => "{$ticket->id}:{$step->id}",
        ]);
    }
}
