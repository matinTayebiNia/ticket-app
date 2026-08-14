<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class BulkApprovalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApprovalStep::query()->create(['order' => 1, 'name' => 'Technical review', 'required_role' => UserRole::AdminLevel1]);
        ApprovalStep::query()->create(['order' => 2, 'name' => 'Final approval', 'required_role' => UserRole::AdminLevel2]);
    }

    public function test_bulk_approve_transitions_only_eligible_tickets_and_reports_the_skipped_count(): void
    {
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $awaitingLevel1 = Ticket::factory()->count(2)->create();
        $awaitingLevel2 = Ticket::factory()->create();
        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$awaitingLevel2->id}/approve")->assertOk();

        $ids = [...$awaitingLevel1->pluck('id')->all(), $awaitingLevel2->id];

        $response = $this->actingAs($level1)->postJson('/api/v1/admin/tickets/bulk-approve', ['ticket_ids' => $ids]);

        $response->assertOk();
        $response->assertJsonCount(2, 'approved_ticket_ids');
        $response->assertJsonCount(1, 'skipped_ticket_ids');
        $this->assertEqualsCanonicalizing($awaitingLevel1->pluck('id')->all(), $response->json('approved_ticket_ids'));
        $this->assertSame([$awaitingLevel2->id], $response->json('skipped_ticket_ids'));

        foreach ($awaitingLevel1 as $ticket) {
            $this->assertSame(2, $ticket->fresh()->current_step_order);
        }
    }

    public function test_bulk_approve_is_idempotent_on_resubmission(): void
    {
        $level1 = User::factory()->adminLevel1()->create();
        $tickets = Ticket::factory()->count(2)->create();
        $ids = $tickets->pluck('id')->all();

        $first = $this->actingAs($level1)->postJson('/api/v1/admin/tickets/bulk-approve', ['ticket_ids' => $ids]);
        $first->assertJsonCount(2, 'approved_ticket_ids');

        // Resubmitting the same IDs is a no-op: nothing left eligible at level 1.
        $second = $this->actingAs($level1)->postJson('/api/v1/admin/tickets/bulk-approve', ['ticket_ids' => $ids]);
        $second->assertJsonCount(0, 'approved_ticket_ids');
        $second->assertJsonCount(2, 'skipped_ticket_ids');

        foreach ($tickets as $ticket) {
            $this->assertSame(2, $ticket->fresh()->current_step_order);
        }
    }

    public function test_bulk_approve_with_an_unknown_id_reports_it_as_skipped_not_an_error(): void
    {
        $level1 = User::factory()->adminLevel1()->create();
        $ticket = Ticket::factory()->create();

        $response = $this->actingAs($level1)->postJson('/api/v1/admin/tickets/bulk-approve', [
            'ticket_ids' => [$ticket->id, 999999],
        ]);

        $response->assertOk();
        $response->assertJsonFragment(['approved_ticket_ids' => [$ticket->id]]);
        $response->assertJsonFragment(['skipped_ticket_ids' => [999999]]);
    }

    public function test_a_plain_user_cannot_bulk_approve(): void
    {
        $user = User::factory()->create();
        $ticket = Ticket::factory()->create();

        $this->actingAs($user)
            ->postJson('/api/v1/admin/tickets/bulk-approve', ['ticket_ids' => [$ticket->id]])
            ->assertForbidden();
    }
}
