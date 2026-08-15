<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ticketing\Database\Seeders\AdminUserSeeder;
use Modules\Ticketing\Database\Seeders\ApprovalStepSeeder;
use Modules\Ticketing\Database\Seeders\DemoDataSeeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            ApprovalStepSeeder::class,
            AdminUserSeeder::class,
            DemoDataSeeder::class,
        ]);
    }
}
