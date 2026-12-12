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
            if (
                !$installed || DB::table('users')->exists()
                || !DB::table('migrations')->where('migration', 'like', '%_create_aurora_baseline')->where('batch', 1)->exists()
                || DB::table('migrations')->where('batch', '<>', 1)->exists()
            ) {
                return;
            }

            // A fresh database may have multiple migrations in its initial batch.
            // Replace the exact baseline defaults only on initial, unused installation.
            $legacy = ['goal_completed' => 20, 'habit_completed' => 1, 'milestone_completed' => 10, 'task_completed' => 2];
            $current = DB::table('coin_reward_settings')->orderBy('key')->pluck('coins', 'key')->map(static fn($coins): int => (int) $coins)->all();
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
