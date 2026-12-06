<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Explicit one-time configuration upgrade. Never changes earned XP, awards or balances. */
final class CoinBalanceSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $old = ['task_completed' => 2, 'habit_completed' => 1, 'milestone_completed' => 5, 'goal_completed' => 10];
            $new = ['task_completed' => 1, 'habit_completed' => 1, 'milestone_completed' => 3, 'goal_completed' => 5];
            $streaks = [1 => 2, 2 => 2, 3 => 2, 5 => 3, 7 => 5, 14 => 8, 30 => 12, 60 => 20];
            $existing = DB::table('coin_reward_settings')->pluck('coins', 'key');
            foreach ($old as $key => $amount) {
                $value = $existing->get($key);
                if (!is_numeric($value) || !in_array((int) $value, [$amount, $new[$key]], true)) {
                    throw new RuntimeException('Customized or missing reward: ' . $key . '. No configuration changed.');
                }
            }
            foreach ($streaks as $day => $amount) {
                $key = 'streak_' . $day;
                if ($existing->has($key) && (int) $existing->get($key) !== $amount) {
                    throw new RuntimeException('Customized streak reward: ' . $key . '. No configuration changed.');
                }
            }
            foreach ($new as $key => $amount) {
                if ((int) $existing->get($key) !== $amount) {
                    DB::table('coin_reward_settings')->where('key', $key)->update(['coins' => $amount, 'updated_at' => now()]);
                }
            }
            foreach ($streaks as $day => $amount) {
                $key = 'streak_' . $day;
                if (!$existing->has($key)) {
                    DB::table('coin_reward_settings')->insert(['key' => $key, 'coins' => $amount, 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            // Preserve the previous coin amount for non-standard, already configured streak thresholds.
            $custom = DB::table('bonuses')->join('bonus_contexts', 'bonuses.bonus_context_id', '=', 'bonus_contexts.id')
                ->where('bonus_contexts.key', 'streak')->where('bonuses.type', 'flat')->whereNotNull('bonuses.streak_days')
                ->where('bonuses.streak_days', '>', 0)->orderByDesc('bonuses.active')->orderBy('bonuses.id')
                ->get(['bonuses.streak_days', 'bonuses.value']);
            foreach ($custom as $rule) {
                $day = (int) $rule->streak_days;
                if (isset($streaks[$day]))
                    continue;
                $key = 'streak_' . $day;
                if (!DB::table('coin_reward_settings')->where('key', $key)->exists()) {
                    DB::table('coin_reward_settings')->insert(['key' => $key, 'coins' => max(0, (int) $rule->value), 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
    }
}
