<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\Events;

use Modules\Dispatching\Models\OutboxMessage;

final class MessageDispatched
{
    public function __construct(
        public readonly OutboxMessage $message,
    ) {}
}
