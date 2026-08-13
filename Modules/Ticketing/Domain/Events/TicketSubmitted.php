<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Events;

use Modules\Ticketing\Models\Ticket;

final class TicketSubmitted
{
    public function __construct(
        public readonly Ticket $ticket,
    ) {}
}
