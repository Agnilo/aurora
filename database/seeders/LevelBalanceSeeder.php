<?php

namespace Database\Seeders;

use App\Services\LevelsService;
use App\Services\TranslationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Explicit, one-time upgrade of the previous default economy. Not called by DatabaseSeeder. */
final class LevelBalanceSeeder extends Seeder
{
    public function run(): void
    {
        $old = [[1, 4, 450, 0, 'level.1'], [5, 9, 1200, 10, 'level.5'], [10, 14, 2100, 50, 'level.10'], [15, 19, 3200, 200, 'level.20']];
        $catalog = CoreSeedData::read()['levels'];
        $signature = static fn(array $r): array => [(int) $r['level_from'], (int) $r['level_to'], (int) $r['xp_required'], (int) $r['reward_coins'], $r['translation_key']];
        $target = array_map($signature, $catalog);
        if (count($target) !== 7) {
            throw new RuntimeException('Apply the A.4 source update first.');
        }
        $changed = DB::transaction(function () use ($old, $catalog, $signature, $target): bool {
            $rows = DB::table('levels')->orderBy('level_from')->get()->map(static fn($r): array => (array) $r)->all();
            $current = array_map($signature, $rows);
            if ($current === $target) {
                return false;
            }
            if ($current !== $old) {
                throw new RuntimeException('Existing level settings differ from the previous defaults. No data changed.');
            }
            foreach ($catalog as $row) {
                $data = $row;
                unset($data['id'], $data['created_at']);
                $data['updated_at'] = now();
                if (DB::table('levels')->where('level_from', $row['level_from'])->exists()) {
                    DB::table('levels')->where('level_from', $row['level_from'])->update($data);
                } else {
                    DB::table('levels')->insert($data + ['created_at' => now()]);
                }
            }
            $raw = file_get_contents(database_path('data/translation-catalog.json'));
            if ($raw === false)
                throw new RuntimeException('Missing translation catalog.');
            $translations = json_decode($raw, true, 512, JSON_THROW_ON_ERROR)['translations'];
            $titles = array_filter($translations, static fn(array $r): bool => $r['group'] === 'gamification' && in_array($r['key'], ['level.20_24', 'level.25', 'level.30'], true));
            if (count($titles) !== 6)
                throw new RuntimeException('Missing new level translations.');
            foreach ($titles as $row) {
                $identity = array_intersect_key($row, array_flip(['group', 'key', 'language_code']));
                if (!DB::table('translations')->where($identity)->exists()) {
                    DB::table('translations')->insert($identity + ['value' => $row['value'], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
            // Refresh cumulative display thresholds only. Existing XP, attained level,
            // earned coins and award history remain unchanged. The next normal XP sync
            // processes any newly reachable levels through the usual award-once logic.
            $threshold = 0;
            for ($level = 1; $level <= 34; $level++) {
                $cost = LevelsService::xpForNextLevel($level);
                if ($cost === null)
                    throw new RuntimeException('Incomplete level progression.');
                $threshold += $cost;
                DB::table('user_game_details')->where('level', $level)->update(['xp_next' => $threshold]);
            }
            return true;
        });
        if ($changed)
            app(TranslationService::class)->flushCache();
    }
}
