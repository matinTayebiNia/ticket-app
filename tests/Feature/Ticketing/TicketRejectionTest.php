<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class TicketRejectionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApprovalStep::query()->create(['order' => 1, 'name' => 'Technical review', 'required_role' => UserRole::AdminLevel1]);
        ApprovalStep::query()->create(['order' => 2, 'name' => 'Final approval', 'required_role' => UserRole::AdminLevel2]);
    }

    public function test_reason_is_mandatory_to_reject(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();

        $response = $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/reject", []);

        $response->assertUnprocessable();
        $response->assertJsonValidationErrors('reason');
    }

    public function test_level_1_rejection_terminates_the_ticket_and_records_who_and_why(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();

        $response = $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/reject", [
            'reason' => 'Missing required documentation.',
        ]);

        $response->assertOk();
        $ticket->refresh();

        $this->assertSame(TicketStatus::Rejected, $ticket->status);
        $step1 = ApprovalStep::query()->where('order', 1)->firstOrFail();
        $this->assertSame($step1->id, $ticket->rejected_at_step_id);

        $log = $ticket->logs()->latest('sequence')->first();
        $this->assertSame($level1->id, $log->actor_id);
        $this->assertSame('Missing required documentation.', $log->reason);
    }

    public function test_level_2_rejection_after_level_1_approval_is_recorded_at_the_right_step(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/reject", [
            'reason' => 'Budget not approved.',
        ])->assertOk();

        $ticket->refresh();
        $this->assertSame(TicketStatus::Rejected, $ticket->status);
        $step2 = ApprovalStep::query()->where('order', 2)->firstOrFail();
        $this->assertSame($step2->id, $ticket->rejected_at_step_id);

        // Visible to the owning user via the API.
        $response = $this->actingAs($ticket->user)->getJson("/api/v1/tickets/{$ticket->id}");
        $response->assertOk();
        $response->assertJsonPath('data.rejected_at_step_name', 'Final approval');
        $response->assertJsonFragment(['reason' => 'Budget not approved.']);
    }

    public function test_rejection_is_terminal_and_cannot_be_approved_afterwards(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/reject", ['reason' => 'No.'])
            ->assertOk();

        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")
            ->assertForbidden();
    }
}
