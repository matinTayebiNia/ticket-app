<?php

declare(strict_types=1);

namespace Tests\Feature\Ticketing;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;
use Tests\TestCase;

final class TicketApiShapeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        ApprovalStep::query()->create(['order' => 1, 'name' => 'Technical review', 'required_role' => UserRole::AdminLevel1]);
        ApprovalStep::query()->create(['order' => 2, 'name' => 'Final approval', 'required_role' => UserRole::AdminLevel2]);
    }

    public function test_the_index_endpoint_returns_the_documented_paginated_shape(): void
    {
        $user = User::factory()->create();
        Ticket::factory()->count(3)->create(['user_id' => $user->id]);

        $response = $this->actingAs($user)->getJson('/api/v1/tickets');

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                '*' => ['id', 'tracking_code', 'title', 'description', 'status', 'display_status', 'current_step_order', 'created_at'],
            ],
            'links' => ['first', 'last', 'prev', 'next'],
            'meta' => ['current_page', 'per_page', 'total'],
        ]);
        $this->assertCount(3, $response->json('data'));
    }

    public function test_the_index_endpoint_only_returns_the_authenticated_users_own_tickets(): void
    {
        $user = User::factory()->create();
        $other = User::factory()->create();
        Ticket::factory()->create(['user_id' => $user->id]);
        Ticket::factory()->create(['user_id' => $other->id]);

        $response = $this->actingAs($user)->getJson('/api/v1/tickets');

        $response->assertJsonCount(1, 'data');
    }

    public function test_the_show_endpoint_returns_the_documented_shape_with_timeline(): void
    {
        $ticket = Ticket::factory()->create();

        $response = $this->actingAs($ticket->user)->getJson("/api/v1/tickets/{$ticket->id}");

        $response->assertOk();
        $response->assertJsonStructure([
            'data' => [
                'id', 'tracking_code', 'title', 'description', 'status', 'display_status',
                'current_step_order', 'rejected_at_step_name', 'attachment',
                'current_step_name', 'can_decide', 'approval_chain',
                'user' => ['id', 'name', 'email'],
                'logs',
                'created_at',
            ],
        ]);
        $response->assertJsonPath('data.current_step_name', 'Technical review');
        $response->assertJsonPath('data.approval_chain', [
            ['order' => 1, 'name' => 'Technical review', 'state' => 'current'],
            ['order' => 2, 'name' => 'Final approval', 'state' => 'upcoming'],
        ]);
    }

    public function test_can_decide_is_true_only_for_the_admin_whose_role_matches_the_current_step(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();

        $this->actingAs($level1)->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertJsonPath('data.can_decide', true);
        $this->actingAs($level2)->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertJsonPath('data.can_decide', false);
        $this->actingAs($ticket->user)->getJson("/api/v1/tickets/{$ticket->id}")
            ->assertJsonPath('data.can_decide', false);
    }

    public function test_approval_chain_reflects_progress_after_a_rejection(): void
    {
        $ticket = Ticket::factory()->create();
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();
        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$ticket->id}/approve")->assertOk();
        $this->actingAs($level2)->postJson("/api/v1/admin/tickets/{$ticket->id}/reject", ['reason' => 'no'])->assertOk();

        $response = $this->actingAs($ticket->user)->getJson("/api/v1/tickets/{$ticket->id}");

        $response->assertJsonPath('data.approval_chain', [
            ['order' => 1, 'name' => 'Technical review', 'state' => 'done'],
            ['order' => 2, 'name' => 'Final approval', 'state' => 'rejected'],
        ]);
    }

    public function test_the_admin_queue_only_lists_tickets_awaiting_that_level(): void
    {
        $level1 = User::factory()->adminLevel1()->create();
        $level2 = User::factory()->adminLevel2()->create();
        $awaitingLevel1 = Ticket::factory()->create();
        $awaitingLevel2 = Ticket::factory()->create();
        $this->actingAs($level1)->postJson("/api/v1/admin/tickets/{$awaitingLevel2->id}/approve")->assertOk();

        $response = $this->actingAs($level1)->getJson('/api/v1/admin/tickets');
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $awaitingLevel1->id);

        $response = $this->actingAs($level2)->getJson('/api/v1/admin/tickets');
        $response->assertJsonCount(1, 'data');
        $response->assertJsonPath('data.0.id', $awaitingLevel2->id);
    }
}
