<?php

declare(strict_types=1);

// Standalone read-only audit. No Laravel bootstrap, no seeder, no migration.
$root = dirname(__DIR__, 2);
$reportPath = $root . '/aurora-existing-database-audit.json';
$report = ['passed' => false, 'scope' => 'Read-only comparison of current SQLite and pre-baseline backup; no personal row contents exported.'];
function requireAudit(bool $condition, string $message): void
{
    if (!$condition)
        throw new RuntimeException($message);
}
function readJson(string $path): array
{
    $raw = file_get_contents($path);
    requireAudit($raw !== false, 'Required audit reference file missing.');
    $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
    requireAudit(is_array($data), 'Invalid audit reference.');
    return $data;
}
function openReadOnly(string $file): PDO
{
    $path = realpath($file);
    requireAudit($path !== false && is_file($path) && is_readable($path), 'SQLite file missing or unreadable.');
    $db = new PDO('sqlite:' . $path, null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::SQLITE_ATTR_OPEN_FLAGS => PDO::SQLITE_OPEN_READONLY]);
    $db->exec('PRAGMA query_only = ON');
    $db->beginTransaction();
    return $db;
}
function schemaFingerprint(PDO $db): string
{
    $sql = $db->query("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%' AND tbl_name <> 'migrations'")->fetchAll(PDO::FETCH_COLUMN);
    sort($sql, SORT_STRING);
    return hash('sha256', implode("\n", $sql));
}
function tableNames(PDO $db): array
{
    return $db->query("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%' ORDER BY name")->fetchAll(PDO::FETCH_COLUMN);
}
function rows(PDO $db, string $table): array
{
    $quoted = '"' . str_replace('"', '""', $table) . '"';
    return $db->query('SELECT * FROM ' . $quoted)->fetchAll(PDO::FETCH_ASSOC);
}
function canonical(array $rows): array
{
    $result = [];
    foreach ($rows as $row) {
        ksort($row);
        $result[] = json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }
    sort($result, SORT_STRING);
    return $result;
}
function checks(PDO $db): array
{
    return [
        'integrity_ok' => $db->query('PRAGMA integrity_check')->fetchAll(PDO::FETCH_COLUMN) === ['ok'],
        'foreign_key_violations' => count($db->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC)),
        'schema_sha256' => schemaFingerprint($db),
        'application_tables' => count(array_diff(tableNames($db), ['migrations'])),
        'explicit_indexes' => (int) $db->query("SELECT COUNT(*) FROM sqlite_master WHERE type='index' AND sql IS NOT NULL AND tbl_name <> 'migrations'")->fetchColumn(),
    ];
}
try {
    requireAudit($argc === 3, 'Usage: php tests/audit/verify-existing-database.php CURRENT.sqlite PRE_BASELINE_BACKUP.sqlite');
    requireAudit(realpath($argv[1]) !== realpath($argv[2]), 'Current and backup must be distinct files.');
    $current = openReadOnly($argv[1]);
    $backup = openReadOnly($argv[2]);
    $expected = trim((string) file_get_contents($root . '/database/baseline/schema-fingerprint.txt'));
    requireAudit(preg_match('/^[a-f0-9]{64}$/D', $expected) === 1, 'Invalid baseline fingerprint.');
    $report['backup'] = checks($backup);
    $report['current'] = checks($current);
    $report['schema_matches_baseline'] = $report['backup']['schema_sha256'] === $expected && $report['current']['schema_sha256'] === $expected;
    requireAudit(tableNames($backup) === tableNames($current), 'Database table lists differ.');
    requireAudit($report['schema_matches_baseline'], 'Backup or current schema differs from audited baseline.');
    $baseline = '2026_12_05_235900_create_aurora_baseline';
    $oldHistory = rows($backup, 'migrations');
    $newHistory = rows($current, 'migrations');
    $newBaseline = array_values(array_filter($newHistory, static fn(array $r): bool => $r['migration'] === $baseline));
    $newOther = array_values(array_filter($newHistory, static fn(array $r): bool => $r['migration'] !== $baseline));
    $manifest = readJson($root . '/database/baseline/legacy-migrations.json');
    $report['migration_history'] = [
        'before' => count($oldHistory),
        'after' => count($newHistory),
        'baseline_registered_once' => count($newBaseline) === 1,
        'legacy_history_preserved' => canonical($oldHistory) === canonical($newOther),
        'legacy_manifest_complete' => array_diff($manifest, array_column($newOther, 'migration')) === [],
    ];
    $patch = readJson($root . '/database/data/translation-review-patch.json');
    $beforeTranslations = array_column(rows($backup, 'translations'), null, 'id');
    $afterTranslations = array_column(rows($current, 'translations'), null, 'id');
    $applied = 0;
    $expectedTranslations = $beforeTranslations;
    foreach ($patch as $change) {
        $id = $change['id'];
        $before = $beforeTranslations[$id] ?? null;
        $after = $afterTranslations[$id] ?? null;
        if (!$before || !$after)
            continue;
        $sameIdentity = true;
        foreach (['group', 'key', 'language_code'] as $field) {
            $sameIdentity = $sameIdentity && $before[$field] === $change[$field] && $after[$field] === $change[$field];
        }
        if (!$sameIdentity || $before['value'] !== $change['original'] || $after['value'] !== $change['value'])
            continue;
        $applied++;
        $expectedTranslations[$id]['value'] = $change['value'];
        $expectedTranslations[$id]['updated_at'] = $after['updated_at'];
    }
    $report['translation_review'] = [
        'expected_changes' => count($patch),
        'verified_changes' => $applied,
        'only_approved_changes' => canonical(array_values($expectedTranslations)) === canonical(array_values($afterTranslations)),
        'remaining_lt_en_semicolons' => (int) $current->query("SELECT COUNT(*) FROM translations WHERE language_code IN ('lt','en') AND instr(value, ';') > 0")->fetchColumn(),
        'historical_fr_count' => (int) $current->query("SELECT COUNT(*) FROM translations WHERE language_code = 'fr'")->fetchColumn(),
    ];
    // These are operational, not persistent application/domain data. Changes are reported separately.
    $volatile = ['cache', 'cache_locks', 'sessions', 'jobs', 'job_batches', 'failed_jobs', 'password_reset_tokens'];
    $report['table_comparison'] = [];
    $persistentChanges = [];
    $operationalChanges = [];
    foreach (tableNames($current) as $table) {
        if (in_array($table, ['translations', 'migrations'], true))
            continue;
        $a = rows($backup, $table);
        $b = rows($current, $table);
        $same = canonical($a) === canonical($b);
        $report['table_comparison'][$table] = ['before' => count($a), 'after' => count($b), 'unchanged' => $same];
        if (!$same) {
            if (in_array($table, $volatile, true))
                $operationalChanges[] = $table;
            else
                $persistentChanges[] = $table;
        }
    }
    $report['persistent_tables_needing_review'] = $persistentChanges;
    $report['operational_tables_changed'] = $operationalChanges;
    $m = $report['migration_history'];
    $t = $report['translation_review'];
    $report['passed'] = $report['backup']['integrity_ok'] && $report['current']['integrity_ok']
        && $report['backup']['foreign_key_violations'] === 0 && $report['current']['foreign_key_violations'] === 0
        && $report['current']['application_tables'] === 62 && $report['current']['explicit_indexes'] === 67
        && $m['baseline_registered_once'] && $m['legacy_history_preserved'] && $m['legacy_manifest_complete']
        && $t['expected_changes'] === 181 && $t['verified_changes'] === $t['expected_changes']
        && $t['only_approved_changes'] && $t['remaining_lt_en_semicolons'] === 0 && $persistentChanges === [];
    $current->rollBack();
    $backup->rollBack();
    echo $report['passed'] ? "PASS: baseline adoption and approved translation changes verified.\n" : "REVIEW: inspect report; legitimate application activity may explain differences.\n";
} catch (Throwable $e) {
    // No stack trace or row contents are exported.
    $report['error'] = $e instanceof RuntimeException && !($e instanceof PDOException) ? $e->getMessage() : 'Audit could not complete. Check PDO SQLite availability and input files.';
    fwrite(STDERR, $report['error'] . "\n");
}
$json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR) . "\n";
if (file_put_contents($reportPath, $json) === false)
    exit(2);
echo "Report: aurora-existing-database-audit.json\n";
exit($report['passed'] ? 0 : 1);
