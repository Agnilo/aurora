<?php

namespace Database\Seeders;

use App\Services\TranslationService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class TranslationSeeder extends Seeder
{
    public function run(): void
    {
        $changed = DB::transaction(function (): bool {
            $history = DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
            // Adopted databases are administrator-managed, even when their catalog is empty.
            if (($history[0] ?? null) !== '2026_12_05_235900_create_aurora_baseline') {
                return false;
            }
            $tables = ['translation_groups', 'translations'];
            $legacy = $this->read('baseline/legacy-migration-data.json');
            $actual = [];
            foreach ($tables as $table) {
                $actual[$table] = DB::table($table)->orderBy('id')->get()->map(static fn($row): array => (array) $row)->all();
            }
            $empty = $actual['translation_groups'] === [] && $actual['translations'] === [];
            $pristine = true;
            $legacyIdsPresent = false;
            foreach ($tables as $table) {
                $pristine = $pristine && $this->normalize($actual[$table]) === $this->normalize($legacy[$table]);
                $legacyIdsPresent = $legacyIdsPresent || array_intersect(array_column($actual[$table], 'id'), array_column($legacy[$table], 'id')) !== [];
            }
            if (!$empty && !$pristine) {
                if ($legacyIdsPresent || $actual['translation_groups'] === [] || $actual['translations'] === []) {
                    throw new RuntimeException('Partial or modified legacy translation catalog; no changes made.');
                }
                // An initialized catalog may have been edited, extended or reduced by an administrator.
                return false;
            }
            if (DB::table('users')->exists()) {
                throw new RuntimeException('Translation catalog is in use; no changes made.');
            }
            $data = $this->read('data/translation-catalog.json');
            $this->validateCatalog($data);
            DB::table('translations')->delete();
            DB::table('translation_groups')->delete();
            foreach ($tables as $table) {
                foreach (array_chunk($data[$table], 100) as $rows) {
                    DB::table($table)->insert($rows);
                }
            }
            return true;
        });
        if ($changed) {
            app(TranslationService::class)->flushCache();
        }
    }

    private function read(string $path): array
    {
        $raw = file_get_contents(database_path($path));
        if ($raw === false) {
            throw new RuntimeException('Missing translation seed data: ' . $path);
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid translation seed data: ' . $path);
        }
        return $data;
    }

    private function normalize(array $rows): array
    {
        $result = [];
        foreach ($rows as $row) {
            unset($row['created_at'], $row['updated_at']);
            ksort($row);
            $result[(int) $row['id']] = $row;
        }
        ksort($result);
        return $result;
    }

    private function validateCatalog(array $data): void
    {
        if (
            array_keys($data) !== ['translation_groups', 'translations']
            || count($data['translation_groups']) !== 44 || count($data['translations']) !== 4566
        ) {
            throw new RuntimeException('Unexpected translation catalog size.');
        }
        $groups = array_column($data['translation_groups'], 'key');
        if (count(array_unique($groups)) !== 44) {
            throw new RuntimeException('Duplicate translation group.');
        }
        $languages = DB::table('languages')->whereIn('code', ['lt', 'en'])->pluck('code')->all();
        if (count($languages) !== 2) {
            throw new RuntimeException('Install LT and EN languages before translations.');
        }
        $pairs = ['lt' => [], 'en' => []];
        foreach ($data['translations'] as $row) {
            $locale = $row['language_code'];
            if (!isset($pairs[$locale]) || !in_array($row['group'], $groups, true) || !is_string($row['value']) || str_contains($row['value'], ';')) {
                throw new RuntimeException('Invalid translation catalog row.');
            }
            $key = json_encode([$row['group'], $row['key']], JSON_THROW_ON_ERROR);
            if (isset($pairs[$locale][$key])) {
                throw new RuntimeException('Duplicate translation key.');
            }
            $pairs[$locale][$key] = true;
        }
        if (count($pairs['lt']) !== 2283 || count($pairs['en']) !== 2283 || array_diff_key($pairs['lt'], $pairs['en']) !== []) {
            throw new RuntimeException('Incomplete LT/EN translation pairs.');
        }
    }
}
