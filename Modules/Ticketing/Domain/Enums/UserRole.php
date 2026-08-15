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
            self::User => 'کاربر',
            self::AdminLevel1 => 'مدیر سطح ۱',
            self::AdminLevel2 => 'مدیر سطح ۲',
        };
    }
}
