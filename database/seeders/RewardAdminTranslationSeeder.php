<?php

namespace Database\Seeders;

use App\Services\TranslationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class RewardAdminTranslationSeeder extends Seeder
{
    public function run(): void
    {
        $raw = file_get_contents(database_path('data/translation-catalog.json'));
        if ($raw === false) {
            throw new RuntimeException('Missing translation catalog.');
        }
        /** @var array{translations: list<array{group: string, key: string, language_code: string, value: string}>} $data */
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $rows = array_values(array_filter($data['translations'], static fn(array $row): bool => $row['group'] === 'admin' && str_starts_with($row['key'], 'reward_admin.')));
        if (count($rows) !== 18) {
            throw new RuntimeException('Install A.11.6 translation catalog first.');
        }
        DB::transaction(function () use ($rows): void {
            foreach ($rows as $row) {
                $identity = ['group' => $row['group'], 'key' => $row['key'], 'language_code' => $row['language_code']];
                // Preserve existing administrator-edited translations and existing IDs.
                if (!DB::table('translations')->where($identity)->exists()) {
                    DB::table('translations')->insert($identity + ['value' => $row['value'], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
        app(TranslationService::class)->flushCache();
    }
}
