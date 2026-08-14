<?php

declare(strict_types=1);

namespace Modules\Ticketing\Policies;

use App\Models\User;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Domain\StateMachine\ApprovalChain;
use Modules\Ticketing\Models\Ticket;

final class TicketPolicy
{
    public function __construct(
        private readonly ApprovalChain $chain,
    ) {}

    /**
     * Admins can view any ticket (needed to review/approve); a user may only
     * view their own — never another user's ticket or its attachment.
     */
    public function view(User $user, Ticket $ticket): bool
    {
        return $user->role->isAdmin() || $ticket->user_id === $user->id;
    }

    public function create(User $user): bool
    {
        return $user->role === UserRole::User;
    }

    /**
     * True only for the admin level whose role matches the ticket's current
     * step — this is the one place level checks live, never inline in a
     * controller `if`.
     */
    public function decide(User $user, Ticket $ticket): bool
    {
        if ($ticket->status !== TicketStatus::Pending) {
            return false;
        }

        $step = $this->chain->currentStep($ticket);

        return $step !== null && $user->role === $step->required_role;
    }
}
