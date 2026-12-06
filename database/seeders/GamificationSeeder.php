<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class GamificationSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $installed = CoreSeedData::install(['levels', 'xp_rules', 'bonus_contexts', 'bonuses']);
            if (!$installed || DB::table('users')->exists() || DB::table('migrations')->count() !== 1
                || !DB::table('migrations')->where('migration', 'like', '%_create_aurora_baseline')->exists()) {
                return;
            }

            // The baseline retains the original migration defaults for regression tests.
            // Replace those exact defaults only on a newly initialized, unused database.
            $legacy = ['goal_completed' => 20, 'habit_completed' => 1, 'milestone_completed' => 10, 'task_completed' => 2];
            $current = DB::table('coin_reward_settings')->orderBy('key')->pluck('coins', 'key')->map(static fn ($coins): int => (int) $coins)->all();
            if ($current !== $legacy) {
                return;
            }
            foreach (CoreSeedData::read()['coin_reward_settings'] as $row) {
                $query = DB::table('coin_reward_settings')->where('key', $row['key']);
                if ($query->exists()) {
                    $query->update(['coins' => $row['coins'], 'updated_at' => $row['updated_at']]);
                } else {
                    DB::table('coin_reward_settings')->insert($row);
                }
            }
        });
    }
}
