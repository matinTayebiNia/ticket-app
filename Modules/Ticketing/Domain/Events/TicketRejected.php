<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Events;

use App\Models\User;
use Modules\Ticketing\Models\ApprovalStep;
use Modules\Ticketing\Models\Ticket;

final class TicketRejected
{
    public function __construct(
        public readonly Ticket $ticket,
        public readonly ApprovalStep $step,
        public readonly User $actor,
        public readonly string $reason,
    ) {}
}
