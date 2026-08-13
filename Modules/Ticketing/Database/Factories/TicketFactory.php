<?php

declare(strict_types=1);

namespace Modules\Ticketing\Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

/**
 * @extends Factory<Ticket>
 */
class TicketFactory extends Factory
{
    protected $model = Ticket::class;

    public function definition(): array
    {
        return [
            'user_id' => User::factory(),
            'title' => fake()->sentence(6),
            'description' => fake()->paragraph(),
            'status' => TicketStatus::Pending,
            'current_step_order' => 1,
        ];
    }

    public function pending(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Pending,
            'current_step_order' => 1,
        ]);
    }

    public function awaitingStep(int $order): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Pending,
            'current_step_order' => $order,
        ]);
    }

    public function rejected(?ApprovalStep $step = null): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Rejected,
            'rejected_at_step_id' => $step?->id,
        ]);
    }

    public function dispatching(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Dispatching,
            'current_step_order' => ApprovalStep::maxOrder() + 1,
        ]);
    }

    public function dispatched(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::Dispatched,
            'current_step_order' => ApprovalStep::maxOrder() + 1,
        ]);
    }

    public function dispatchFailed(): static
    {
        return $this->state(fn () => [
            'status' => TicketStatus::DispatchFailed,
            'current_step_order' => ApprovalStep::maxOrder() + 1,
        ]);
    }
}
