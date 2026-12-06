<?php

namespace Database\Seeders;

use App\Services\TranslationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RewardExplanationSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = json_decode(file_get_contents(database_path('data/translation-catalog.json')), true, 512, JSON_THROW_ON_ERROR);
        $keys = ['reward_rules_xp', 'reward_rules_streak', 'reward_rules_next_streak'];
        $rows = array_values(array_filter($catalog['translations'], static fn(array $row): bool => $row['group'] === 'progress' && in_array($row['key'], $keys, true)));
        if (count($rows) !== 6) {
            throw new RuntimeException('Missing reward explanation translations. Apply A.8 first.');
        }
        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $identity = ['group' => $row['group'], 'key' => $row['key'], 'language_code' => $row['language_code']];
                $query = DB::table('translations')->where($identity);
                if (!$query->exists()) {
                    DB::table('translations')->insert($identity + ['value' => $row['value'], 'created_at' => now(), 'updated_at' => now()]);
                } elseif ($query->value('value') !== $row['value']) {
                    $query->update(['value' => $row['value'], 'updated_at' => now()]);
                }
            }
        });
        app(TranslationService::class)->flushCache();
    }
}
