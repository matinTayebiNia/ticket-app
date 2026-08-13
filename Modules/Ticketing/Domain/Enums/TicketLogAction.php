<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Enums;

/**
 * Records what happened. Who did it and at which step are columns on
 * ticket_logs — a case like `ApprovedByLevel1` would reintroduce the
 * hard-coded level coupling this design removes from the status.
 */
enum TicketLogAction: string
{
    case Created = 'created';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case DispatchQueued = 'dispatch_queued';
    case DispatchSucceeded = 'dispatch_succeeded';
    case DispatchFailed = 'dispatch_failed';
}
