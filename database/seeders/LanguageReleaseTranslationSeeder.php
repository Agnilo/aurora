<?php

namespace Database\Seeders;

use App\Services\TranslationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Optional upgrade for an already-installed catalogue. Never overwrites existing text or IDs. */
final class LanguageReleaseTranslationSeeder extends Seeder
{
    public function run(): void
    {
        $raw = file_get_contents(database_path('data/translation-catalog.json'));
        if ($raw === false) {
            throw new RuntimeException('Missing translation catalog.');
        }
        $catalog = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        $keys = [
            'admin' => ['language_core_protected', 'language_delete_with_translations', 'translation_requires_value', 'import_summary_v2', 'language_active_protected', 'translation_csv_help', 'group_not_empty'],
            'legal' => ['document_locale_fallback'],
        ];
        $rows = array_values(array_filter($catalog['translations'], static fn(array $row): bool => in_array($row['language_code'], ['lt', 'en'], true) && in_array($row['key'], $keys[$row['group']] ?? [], true)));
        if (count($rows) !== 16) {
            throw new RuntimeException('Incomplete language release translations.');
        }
        DB::transaction(static function () use ($rows): void {
            if (DB::table('languages')->whereIn('code', ['lt', 'en'])->count() !== 2 || DB::table('translation_groups')->whereIn('key', ['admin', 'legal'])->count() !== 2) {
                throw new RuntimeException('Install the base language catalog first.');
            }
            foreach ($rows as $row) {
                $identity = ['group' => $row['group'], 'key' => $row['key'], 'language_code' => $row['language_code']];
                // No exported numeric IDs and no updates to administrator-managed values.
                if (!DB::table('translations')->where($identity)->exists()) {
                    DB::table('translations')->insertOrIgnore($identity + ['value' => $row['value'], 'created_at' => now(), 'updated_at' => now()]);
                }
            }
        });
        app(TranslationService::class)->flushCache();
    }
}
