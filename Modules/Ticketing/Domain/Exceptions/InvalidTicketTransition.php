<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Exceptions;

use Modules\Ticketing\Domain\Enums\TicketStatus;
use RuntimeException;

final class InvalidTicketTransition extends RuntimeException
{
    public static function fromTo(TicketStatus $from, TicketStatus $to): self
    {
        return new self(sprintf(
            'Cannot transition ticket from "%s" to "%s".',
            $from->value,
            $to->value,
        ));
    }
}
