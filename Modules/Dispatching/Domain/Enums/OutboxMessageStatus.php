<?php

declare(strict_types=1);

namespace Modules\Dispatching\Domain\Enums;

enum OutboxMessageStatus: string
{
    case Pending = 'pending';
    case Delivered = 'delivered';
}
