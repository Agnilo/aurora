<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class LookupSeeder extends Seeder
{
    public function run(): void
    {
        CoreSeedData::install(['categories', 'goal_priorities', 'goal_statuses', 'goal_types', 'task_priorities', 'task_statuses', 'task_types']);
    }
}
