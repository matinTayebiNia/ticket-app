<?php

declare(strict_types=1);

namespace Modules\Ticketing\Listeners;

use Modules\Dispatching\Application\Actions\QueueMessageAction;
use Modules\Ticketing\Domain\Events\TicketFullyApproved;

/**
 * The one place Ticketing reaches into Dispatching — calling its published
 * Application-layer entry point, never its Domain/Infrastructure/Models.
 * The dependency runs this one way only; Dispatching never imports
 * Ticketing (see CLAUDE.md §5).
 */
final class HandOffToDispatch
{
    public function __construct(
        private readonly QueueMessageAction $queueMessage,
    ) {}

    public function handle(TicketFullyApproved $event): void
    {
        $ticket = $event->ticket;

        $this->queueMessage->handle(
            idempotencyKey: "ticket:{$ticket->id}",
            payload: [
                'ticket_id' => $ticket->id,
                'tracking_code' => $ticket->tracking_code,
                'title' => $ticket->title,
            ],
            referenceType: 'ticket',
            referenceId: (string) $ticket->id,
        );
    }
}
