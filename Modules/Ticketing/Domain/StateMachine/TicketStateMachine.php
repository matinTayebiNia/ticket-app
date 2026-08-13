<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\StateMachine;

use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\Exceptions\InvalidTicketTransition;
use Modules\Ticketing\Models\Ticket;

/**
 * The single place in the codebase allowed to assign Ticket::$status.
 * Mutates the in-memory model only — persistence is the caller's job, so a
 * single transaction can save status alongside current_step_order etc.
 */
final class TicketStateMachine
{
    /**
     * @throws InvalidTicketTransition
     */
    public function transition(Ticket $ticket, TicketStatus $to): void
    {
        if (! $ticket->status->canTransitionTo($to)) {
            throw InvalidTicketTransition::fromTo($ticket->status, $to);
        }

        $ticket->status = $to;
    }
}
