<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\Contracts;

use Modules\Dispatching\Domain\ValueObjects\TransportResult;
use Modules\Dispatching\Models\OutboxMessage;

/**
 * One method — the domain never learns what a status code is, only whether
 * delivery succeeded. Swapped at container level (Http in production, Fake
 * in tests) with no conditional anywhere in this module.
 */
interface MessageTransportInterface
{
    public function send(OutboxMessage $message): TransportResult;
}
