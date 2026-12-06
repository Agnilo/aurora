<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Explicit cleanup of obsolete configuration. Never changes reward history. */
final class ObsoleteRewardRulesSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $keys = ['focus_boost', 'general_bonuses_testas'];
            $bonuses = DB::table('bonuses')->whereIn('key', $keys)->get(['id', 'key', 'bonus_context_id']);
            foreach ($bonuses as $bonus) {
                $context = DB::table('bonus_contexts')->where('id', $bonus->bonus_context_id)->value('key');
                if ($context !== 'general_bonuses') {
                    throw new RuntimeException('Bonus has been repurposed: ' . $bonus->key . '. No configuration changed.');
                }
                // Preserve identifiers that may be referenced in historical awards.
                if (DB::table('user_coin_awards')->whereIn('award_type', ['streak', 'bonus'])->where('awardable_id', $bonus->id)->exists()) {
                    throw new RuntimeException('Bonus has reward history: ' . $bonus->key . '. No configuration changed.');
                }
            }
            DB::table('xp_rules')->whereIn('key', ['task_complete', 'milestone_complete', 'goal_complete', 'daily_streak'])->delete();
            DB::table('bonuses')->whereIn('id', $bonuses->pluck('id'))->delete();
        });
    }
}
