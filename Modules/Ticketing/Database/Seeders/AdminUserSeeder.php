<?php

declare(strict_types=1);

namespace Modules\Ticketing\Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Modules\Ticketing\Domain\Enums\UserRole;

/**
 * Admins exist exclusively via this seeder — there is no self-registration
 * path for admin_level_1 / admin_level_2 anywhere in the application.
 */
class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $this->seedAdmin('level1@example.test', 'Level 1 Manager', UserRole::AdminLevel1);
        $this->seedAdmin('level2@example.test', 'Level 2 Manager', UserRole::AdminLevel2);
    }

    /**
     * 'role' is not mass-assignable (by design — see App\Models\User), so
     * seeding it needs forceFill rather than updateOrCreate.
     */
    private function seedAdmin(string $email, string $name, UserRole $role): void
    {
        User::query()->firstOrNew(['email' => $email])->forceFill([
            'name' => $name,
            'password' => Hash::make('password'),
            'role' => $role,
            'email_verified_at' => now(),
        ])->save();
    }
}
