<?php

declare(strict_types=1);

namespace Modules\Ticketing\Listeners;

use Modules\Ticketing\Domain\Events\TicketFullyApproved;
use Modules\Ticketing\Domain\Events\TicketRejected;
use Modules\Ticketing\Notifications\TicketDecisionNotification;

/**
 * "Approved" here means fully approved (chain complete), not each
 * intermediate step — a Level 1 sign-off isn't yet a meaningful outcome for
 * the submitter. Documented assumption, see README.
 */
final class SendDecisionNotification
{
    public function handleFullyApproved(TicketFullyApproved $event): void
    {
        $event->ticket->user->notify(new TicketDecisionNotification($event->ticket, approved: true));
    }

    public function handleRejected(TicketRejected $event): void
    {
        $event->ticket->user->notify(new TicketDecisionNotification($event->ticket, approved: false, reason: $event->reason));
    }
}
