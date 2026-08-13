<?php

declare(strict_types=1);

namespace Modules\Ticketing\Domain\Enums;

enum UserRole: string
{
    case User = 'user';
    case AdminLevel1 = 'admin_level_1';
    case AdminLevel2 = 'admin_level_2';

    public function isAdmin(): bool
    {
        return $this !== self::User;
    }

    public function label(): string
    {
        return match ($this) {
            self::User => 'User',
            self::AdminLevel1 => 'Level 1 Manager',
            self::AdminLevel2 => 'Level 2 Manager',
        };
    }
}
