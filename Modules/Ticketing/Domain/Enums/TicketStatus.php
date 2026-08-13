<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Enums;

enum TicketStatus: string
{
    case Pending = 'pending';
    case Rejected = 'rejected';
    case Dispatching = 'dispatching';
    case Dispatched = 'dispatched';
    case DispatchFailed = 'dispatch_failed';

    /**
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Pending => [self::Rejected, self::Dispatching],
            self::Dispatching => [self::Dispatched, self::DispatchFailed],
            self::DispatchFailed => [self::Dispatching],
            self::Rejected, self::Dispatched => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), strict: true);
    }

    public function isTerminal(): bool
    {
        return match ($this) {
            self::Rejected, self::Dispatched => true,
            default => false,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pending',
            self::Rejected => 'Rejected',
            self::Dispatching => 'Dispatching',
            self::Dispatched => 'Dispatched',
            self::DispatchFailed => 'Dispatch failed',
        };
    }
}
