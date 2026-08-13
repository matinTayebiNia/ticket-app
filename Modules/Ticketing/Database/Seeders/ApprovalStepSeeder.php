<?php

declare(strict_types=1);

namespace Modules\Ticketing\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Ticketing\Domain\Enums\UserRole;
use Modules\Ticketing\Models\ApprovalStep;

/**
 * The entire answer to "what if another admin layer appears": one more row.
 */
class ApprovalStepSeeder extends Seeder
{
    public function run(): void
    {
        ApprovalStep::query()->updateOrCreate(
            ['order' => 1],
            ['name' => 'Technical review', 'required_role' => UserRole::AdminLevel1],
        );

        ApprovalStep::query()->updateOrCreate(
            ['order' => 2],
            ['name' => 'Final approval', 'required_role' => UserRole::AdminLevel2],
        );
    }
}
