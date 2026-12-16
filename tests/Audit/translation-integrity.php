<?php

declare(strict_types=1);

// Read-only translation inventory for the configured DB. No writes or cache invalidation.
// Run from the project root: php tests/Audit/translation-integrity.php
$root = dirname(__DIR__, 2);
require $root . '/vendor/autoload.php';
$app = require $root . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

$connection = DB::connection();
$driver = $connection->getDriverName();
$languages = DB::table('languages')->get(['code', 'is_active', 'is_default']);
$groups = DB::table('translation_groups')->pluck('key')->all();
$codes = $languages->pluck('code')->all();
$active = $languages->filter(static fn($row): bool => (bool) $row->is_active)->pluck('code')->all();
$defaults = $languages->filter(static fn($row): bool => (bool) $row->is_default)->pluck('code')->all();
$duplicateQuery = DB::table('translations')->select('group', 'key', 'language_code')
    ->groupBy('group', 'key', 'language_code')->havingRaw('COUNT(*) > 1');
$duplicates = DB::query()->fromSub($duplicateQuery, 'duplicate_rows')->count();
$coverage = array_fill_keys($codes, 0);
$keys = [];
$blank = $unknownLanguage = $unknownGroup = $orphanLabels = $invalidIdentity = 0;
$groupSet = array_fill_keys($groups, true);
$unmatchedLabels = [];
DB::table('translations')->select('id', 'group', 'key', 'language_code', 'value')->chunkById(500,
    static function ($rows) use (&$coverage, &$keys, &$blank, &$unknownLanguage, &$unknownGroup, &$orphanLabels, &$invalidIdentity, &$unmatchedLabels, $groupSet): void {
        foreach ($rows as $row) {
            $validGroup = is_string($row->group) && trim($row->group) !== '';
            $validKey = is_string($row->key) && trim($row->key) !== '';
            if (!$validGroup || !$validKey) $invalidIdentity++;
            if (!$validGroup || !isset($groupSet[$row->group])) $unknownGroup++;
            if (!array_key_exists($row->language_code, $coverage)) $unknownLanguage++;
            if ($row->group === 'group' && is_string($row->key) && str_ends_with($row->key, '.group')
                && !isset($groupSet[substr($row->key, 0, -6)])) {
                $orphanLabels++;
                $unmatchedLabels[$row->key] = true;
            }
            $hasValue = is_string($row->value) && trim($row->value) !== '';
            if (!$hasValue) $blank++;
            if (!$validGroup || !$validKey) continue;
            $key = json_encode([$row->group, $row->key], JSON_THROW_ON_ERROR);
            $keys[$key] ??= [];
            if ($hasValue && array_key_exists($row->language_code, $coverage) && !isset($keys[$key][$row->language_code])) {
                $keys[$key][$row->language_code] = true;
                $coverage[$row->language_code]++;
            }
        }
    });
$missingPreferenceColumn = !Schema::hasColumn('users', 'preferred_locale');
$invalidPreferences = $missingPreferenceColumn ? null : DB::table('users')->whereNotNull('preferred_locale')
    ->whereNotIn('preferred_locale', $active)->count();
$coverageReport = [];
foreach ($coverage as $code => $filled) {
    $coverageReport[$code] = ['active' => in_array($code, $active, true), 'filled_keys' => $filled, 'missing_keys' => count($keys) - $filled];
}
$missingCore = array_values(array_diff(['lt', 'en'], $active));
$defaultValid = count($defaults) === 1 && in_array($defaults[0], $active, true);
$report = [
    'scope' => 'read-only translation inventory; no HTTP/browser tests; no data values or user identifiers',
    'driver' => $driver,
    'language_count' => count($codes), 'active_languages' => $active,
    'default_languages' => $defaults, 'default_is_valid' => $defaultValid,
    'missing_or_inactive_core_languages' => $missingCore,
    'translation_groups' => count($groups), 'translation_keys' => count($keys),
    'translation_rows' => DB::table('translations')->count(),
    'duplicate_identities' => $duplicates, 'invalid_group_or_key_rows' => $invalidIdentity,
    'unknown_language_rows' => $unknownLanguage, 'unknown_group_rows' => $unknownGroup,
    'unmatched_group_label_rows' => $orphanLabels, 'unmatched_group_label_keys' => array_keys($unmatchedLabels), 'blank_value_rows' => $blank,
    'preferred_locale_column_missing' => $missingPreferenceColumn,
    'invalid_user_locale_count' => $invalidPreferences, 'coverage' => $coverageReport,
];
$report['integrity_ok'] = $defaultValid && $missingCore === [] && $duplicates === 0 && $invalidIdentity === 0
    && $unknownLanguage === 0 && $unknownGroup === 0 && !$missingPreferenceColumn && $invalidPreferences === 0;
echo json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . PHP_EOL;
exit($report['integrity_ok'] ? 0 : 1);
