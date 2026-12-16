<?php

declare(strict_types=1);

// Executed only in the temporary project, never against the source application.
if (!is_file(__DIR__ . '/.aurora-fresh-audit') || !is_file(__DIR__ . '/database/fresh.sqlite')) {
    throw new RuntimeException('Run tests/audit/run-fresh-install.mjs instead.');
}
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

function ensure(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$connection = DB::connection();
$expectedDb = realpath(__DIR__ . '/database/fresh.sqlite');
ensure($connection->getDriverName() === 'sqlite' && $expectedDb !== false
    && realpath($connection->getDatabaseName()) === $expectedDb, 'Refusing unexpected database.');
ensure(!$app->configurationIsCached(), 'Unexpected cached configuration.');
ensure(realpath((string) config('filesystems.disks.public.root')) === realpath(__DIR__ . '/storage/app/public'), 'Unexpected public disk.');
$files = DB::select('PRAGMA database_list');
ensure(count($files) === 1 && $files[0]->name === 'main' && realpath($files[0]->file) === $expectedDb, 'Unexpected attached database.');
if (($argv[1] ?? '') === 'preflight') {
    ensure(DB::select("SELECT name FROM sqlite_master WHERE name NOT LIKE 'sqlite_%'") === [], 'Database must be empty before installation.');
    echo "Verified empty isolated SQLite database.\n";
    exit(0);
}
ensure(($argv[1] ?? '') === 'inspect', 'Unknown audit mode.');
function rowsCanonical(array $rows, bool $omitCreated = false): array
{
    $result = [];
    foreach ($rows as $row) {
        $row = (array) $row;
        if ($omitCreated)
            unset($row['created_at']);
        ksort($row);
        $result[] = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    sort($result, SORT_STRING);
    return $result;
}
$catalog = [];
foreach (['core-system', 'badge-catalog', 'mascot-catalog', 'translation-catalog'] as $name) {
    $raw = file_get_contents(database_path("data/$name.json"));
    ensure($raw !== false, 'Missing catalog: ' . $name);
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    ensure(is_array($data) && array_intersect_key($catalog, $data) === [], 'Duplicate catalog table.');
    $catalog += $data;
}
ensure(count($catalog) === 23 && array_sum(array_map('count', $catalog)) === 4829, 'Unexpected catalog totals.');
$tables = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name");
$tableNames = array_column($tables, 'name');
ensure(count($tableNames) === 64, 'Unexpected table count.');
$indexes = DB::select("SELECT name FROM sqlite_master WHERE type='index' AND sql IS NOT NULL AND tbl_name <> 'migrations'");
ensure(count($indexes) === 67, 'Unexpected explicit index count.');
$history = DB::table('migrations')->pluck('migration')->all();
$expectedHistory = [
    '2026_12_05_235900_create_aurora_baseline',
    '2026_12_12_213752_create_google_calendar_connections_table',
    '2026_12_12_222235_add_automatic_sync_to_google_calendar_connections',
    '2026_12_12_222914_add_sync_habits_to_google_calendar_connections',
    '2026_12_12_225000_add_activity_types_to_google_calendar_connections',
    '2026_12_16_203000_add_preferred_locale_to_users_table',
];
sort($history, SORT_STRING);
ensure($history === $expectedHistory, 'Unexpected migration history.');
ensure(in_array('preferred_locale', array_column(DB::select('PRAGMA table_info(users)'), 'name'), true), 'Missing preferred locale column.');
$counts = [];
$snapshots = [];
foreach ($tableNames as $table) {
    $rows = DB::table($table)->get()->all();
    $counts[$table] = count($rows);
    if (isset($catalog[$table])) {
        $skip = $table === 'coin_reward_settings';
        ensure(rowsCanonical($rows, $skip) === rowsCanonical($catalog[$table], $skip), 'Catalog mismatch: ' . $table);
    } elseif ($table !== 'migrations') {
        ensure($rows === [], 'Unexpected non-catalog data: ' . $table);
    }
    $snapshots[$table] = hash('sha256', implode("\n", rowsCanonical($rows)));
}
ensure(array_diff(array_keys($catalog), $tableNames) === [], 'Missing catalog table.');
$badgeHashes = [];
foreach ($catalog['badges'] as $badge) {
    $source = database_path('data/badge-icons/' . $badge['key'] . '.png');
    $actual = Storage::disk('public')->get($badge['icon_path']);
    ensure(is_file($source) && (@getimagesize($source)[2] ?? null) === IMAGETYPE_PNG && is_string($actual)
        && hash_file('sha256', $source) === hash('sha256', $actual), 'Missing or changed badge icon: ' . $badge['key']);
    $badgeHashes[$badge['key']] = hash('sha256', $actual);
}
$mascotPaths = [];
foreach ($catalog['mascot_items'] as $item) {
    foreach (['layers', 'hair_colors'] as $field) {
        if ($item[$field] === null)
            continue;
        $layers = json_decode($item[$field], true, 512, JSON_THROW_ON_ERROR);
        array_walk_recursive($layers, static function ($value) use (&$mascotPaths): void {
            if ($value === null)
                return;
            ensure(is_string($value) && str_starts_with($value, 'images/mascot/') && !str_contains($value, '..'), 'Invalid mascot path.');
            $mascotPaths[$value] = true;
        });
    }
}
ensure(count($mascotPaths) === 90, 'Unexpected mascot PNG count.');
$mascotHashes = [];
foreach (array_keys($mascotPaths) as $path) {
    $file = public_path($path);
    ensure(is_file($file) && (@getimagesize($file)[2] ?? null) === IMAGETYPE_PNG, 'Missing mascot PNG: ' . $path);
    $mascotHashes[$path] = hash_file('sha256', $file);
}
ksort($badgeHashes);
ksort($mascotHashes);
ensure(DB::select('PRAGMA foreign_key_check') === [], 'Foreign key violations.');
ensure(DB::selectOne('PRAGMA integrity_check')->integrity_check === 'ok', 'Integrity check failed.');
ensure((int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys === 1, 'Foreign keys disabled.');
$summary = [
    'sqlite_version' => DB::selectOne('SELECT sqlite_version() AS version')->version,
    'application_tables' => 63,
    'migration_history_rows' => 6,
    'explicit_indexes' => count($indexes),
    'catalog_tables' => count($catalog),
    'catalog_rows' => 4829,
    'table_counts' => $counts,
    'badge_icons_verified' => count($badgeHashes),
    'mascot_png_verified' => count($mascotHashes),
    'foreign_key_violations' => 0,
    'integrity' => 'ok',
    'snapshot_sha256' => hash('sha256', json_encode([$snapshots, $badgeHashes, $mascotHashes], JSON_THROW_ON_ERROR)),
];
file_put_contents(__DIR__ . '/fresh-install-inspection.json', json_encode($summary, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR));
echo "Verified all 4,829 catalog rows, empty non-catalog tables, and image assets.\n";
