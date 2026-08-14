<?php

declare(strict_types=1);

namespace Modules\Ticketing\Listeners;

use Illuminate\Support\Facades\DB;
use Modules\Dispatching\Domain\Events\MessageDispatched;
use Modules\Dispatching\Domain\Events\MessageFailed;
use Modules\Ticketing\Domain\Contracts\TicketRepositoryInterface;
use Modules\Ticketing\Domain\Enums\TicketStatus;
use Modules\Ticketing\Domain\StateMachine\TicketStateMachine;

/**
 * Dispatching/Dispatched/DispatchFailed on the ticket are projections of
 * outbox state (CLAUDE.md §6.7) — this listener is the only place that
 * projection gets written, and it goes through the state machine like every
 * other transition. MessageDispatched/MessageFailed are generic Dispatching
 * events; filtering to reference_type === 'ticket' is Ticketing deciding
 * what's relevant to itself, not Dispatching learning what a ticket is.
 */
final class RecordStatusChange
{
    public function __construct(
        private readonly TicketRepositoryInterface $tickets,
        private readonly TicketStateMachine $stateMachine,
    ) {}

    public function handleDispatched(MessageDispatched $event): void
    {
        $this->transitionReferencedTicket($event->message, TicketStatus::Dispatched);
    }

    public function handleFailed(MessageFailed $event): void
    {
        $this->transitionReferencedTicket($event->message, TicketStatus::DispatchFailed);
    }

    private function transitionReferencedTicket(object $message, TicketStatus $to): void
    {
        if ($message->reference_type !== 'ticket' || $message->reference_id === null) {
            return;
        }

        DB::transaction(function () use ($message, $to) {
            $ticket = $this->tickets->lockForUpdate((int) $message->reference_id);

            // A second consecutive failure re-targets DispatchFailed, which
            // isn't itself a legal transition (only Dispatching -> DispatchFailed
            // is) — already being there is a no-op, not an error.
            if ($ticket->status === $to) {
                return;
            }

            // A retry's outcome always lands while the ticket is still
            // DispatchFailed from the previous attempt. Dispatching is the
            // only legal predecessor of both Dispatched and DispatchFailed,
            // so step through it first — CLAUDE.md's transition list has no
            // direct DispatchFailed -> Dispatched edge.
            if ($ticket->status === TicketStatus::DispatchFailed) {
                $this->stateMachine->transition($ticket, TicketStatus::Dispatching);
            }

            $this->stateMachine->transition($ticket, $to);
            $ticket->save();
        });
    }
}
