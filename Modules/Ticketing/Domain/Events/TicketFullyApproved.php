<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Events;

use Modules\Ticketing\Models\Ticket;

/**
 * Raised the moment the approval pointer passes the last configured step.
 * Never derived by scanning and folding the log at decision time — see
 * Modules\Ticketing\Domain\StateMachine\ApprovalChain::isFullyApproved().
 */
final class TicketFullyApproved
{
    public function __construct(
        public readonly Ticket $ticket,
    ) {}
}
