<?php

declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

// One-time, allowlisted maintenance utility. Default mode is read-only.
$candidates = [
    'images/mascot/catalog/2dceafc8-d269-4055-8090-d85a9462d6fc.png' => '75e984101035acf6bf791b2136d085693029b2626a4d46005bfff1572f96d8f2',
    'images/mascot/catalog/77a1adad-7915-4f70-b0a4-98aa0d3ca936.png' => '3e082aafd6c0e3d577487d8870d4afced4e79617a3f877ce4d6b5d249fbb26ce',
    'images/mascot/catalog/920824b2-a284-4e7e-b0d7-7d384ed12351.png' => 'f4123655bd68cdf44246e254d7d7145699964d042cc2b372a857252683067a1d',
    'images/mascot/catalog/96b2008b-d370-4e8f-925e-f4b5953dc039.png' => 'af8b08712ddf70838f6d7d2e2351a79c4f2454637eb9563e33f48459de22ac6c',
    'images/mascot/catalog/c37fcb35-85e2-469c-b4cc-ecc24f64e6dd.png' => 'd902ab49c15f01d2beb6453473f499bdbac884c92b7b4ec37338c291c8a43f7e',
    'images/mascot/catalog/c3bca70c-99b9-4779-91ed-9a1a97088503.png' => 'cb71bd304d79bc1291c90ad60114c1b596f69b1ea19c45c5e7ef5dd4213f177b',
    'images/mascot/outfits/beige.png' => '330155bf0ba63882e9b3bdcb1b5a8c7e879331e3ba78058a4fd50f994f681cdb',
];

try {
    if (PHP_SAPI !== 'cli' || !in_array($argv, [[$argv[0]], [$argv[0], '--apply']], true)) {
        throw new RuntimeException('Usage: php cleanup-mascot-assets.php [--apply]');
    }
    $apply = in_array('--apply', $argv, true);
    $root = __DIR__;
    require $root . '/vendor/autoload.php';
    $app = require $root . '/bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $db = DB::connection();
    if ($db->getDriverName() !== 'sqlite' || !is_file($db->getDatabaseName())) {
        throw new RuntimeException('Expected an existing on-disk SQLite database.');
    }
    $db->statement('PRAGMA query_only = ON');
    echo 'Database: ' . $db->getDatabaseName() . PHP_EOL;
    $hits = [];
    $scan = static function (string $contents, string $source) use ($candidates, &$hits): void {
        // Normalize JSON-escaped slashes and Windows separators, including nested JSON strings.
        $contents = strtolower(preg_replace('~\\\\+/~', '/', $contents) ?? $contents);
        $contents = str_replace('\\', '/', $contents);
        foreach ($candidates as $path => $hash) {
            $needle = str_contains($path, '/catalog/') ? pathinfo($path, PATHINFO_FILENAME) : 'outfits/beige';
            if (str_contains($contents, $needle)) {
                $hits[$path][$source] = true;
            }
        }
    };
    foreach (['mascot_items' => ['layers', 'hair_colors'], 'user_mascots' => ['selection']] as $table => $columns) {
        foreach ($db->table($table)->select($columns)->cursor() as $row) {
            foreach ($columns as $column) {
                if ($row->$column === null) {
                    continue;
                }
                $raw = (string) $row->$column;
                $decoded = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($decoded)) {
                    throw new RuntimeException('Unexpected JSON in ' . $table . '.' . $column);
                }
                $scan($raw, 'DB:' . $table . '.' . $column);
                if ($table === 'user_mascots' && ($decoded['outfit'] ?? null) === 'beige') {
                    $hits['images/mascot/outfits/beige.png']['DB:legacy outfit selection'] = true;
                }
            }
        }
    }
    // Require both audited catalog snapshots, not only the current working tree.
    foreach (['database/data/mascot-catalog.json', 'database/baseline/legacy-migration-data.json'] as $required) {
        if (!is_readable($root . '/' . $required)) {
            throw new RuntimeException('Missing required catalog: ' . $required);
        }
        json_decode(file_get_contents($root . '/' . $required), true, 512, JSON_THROW_ON_ERROR);
    }
    foreach (['app', 'bootstrap', 'config', 'database', 'resources', 'routes', 'tests', 'public'] as $dir) {
        if (!is_dir($root . '/' . $dir)) {
            throw new RuntimeException('Missing source directory: ' . $dir);
        }
        $iterator = new RecursiveIteratorIterator(new RecursiveCallbackFilterIterator(
            new RecursiveDirectoryIterator($root . '/' . $dir, FilesystemIterator::SKIP_DOTS),
            static fn (SplFileInfo $entry): bool => !$entry->isLink()
                && !($entry->isDir() && in_array($entry->getFilename(), ['node_modules', 'vendor', 'storage', 'cache', 'images'], true))
        ));
        foreach ($iterator as $entry) {
            if (!$entry->isFile() || !in_array(strtolower($entry->getExtension()), ['php', 'js', 'mjs', 'cjs', 'ts', 'tsx', 'jsx', 'json', 'sql', 'css', 'html', 'vue', 'map', 'xml', 'neon'], true)) {
                continue;
            }
            $path = $entry->getPathname();
            $raw = file_get_contents($path);
            if ($raw === false) {
                throw new RuntimeException('Cannot read ' . $path);
            }
            $scan($raw, substr($path, strlen($root) + 1));
        }
    }
    $bytes = 0;
    $blocked = false;
    foreach ($candidates as $path => $hash) {
        $file = $root . '/public/' . $path;
        if (isset($hits[$path])) {
            echo 'KEEP (reference): ' . $path . ' | ' . implode(', ', array_keys($hits[$path])) . PHP_EOL;
            $blocked = true;
        } elseif (!is_file($file) || is_link($file) || hash_file('sha256', $file) !== $hash) {
            echo 'KEEP (missing or changed hash): ' . $path . PHP_EOL;
            $blocked = true;
        } else {
            $bytes += filesize($file);
            echo 'READY: ' . $path . PHP_EOL;
        }
    }
    if ($blocked) {
        throw new RuntimeException('At least one candidate blocked. No files moved. Review before retrying.');
    }
    printf("7 candidates verified; %d bytes (%.2f MiB).\n", $bytes, $bytes / 1048576);
    if (!$apply) {
        echo 'Dry run only. No changes. Stop application processes before --apply.' . PHP_EOL;
        exit(0);
    }
    // The backup is a sibling of the project, never a public or Git-tracked directory.
    $backup = dirname($root) . '/aurora-mascot-backup-l82d2-' . date('Ymd-His') . '-' . bin2hex(random_bytes(3));
    if (!mkdir($backup, 0700, true)) {
        throw new RuntimeException('Cannot create backup directory.');
    }
    foreach ($candidates as $path => $hash) {
        $target = $backup . '/' . $path;
        if (!is_dir(dirname($target)) && !mkdir(dirname($target), 0700, true)) {
            throw new RuntimeException('Cannot create backup subdirectory.');
        }
        if (!copy($root . '/public/' . $path, $target) || hash_file('sha256', $target) !== $hash) {
            throw new RuntimeException('Backup verification failed. Originals retained.');
        }
    }
    $manifest = json_encode($candidates, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    if (file_put_contents($backup . '/sha256.json', $manifest . PHP_EOL) === false) {
        throw new RuntimeException('Cannot write backup manifest. Originals retained.');
    }
    echo 'Verified backup: ' . $backup . PHP_EOL;
    $removed = [];
    try {
        foreach ($candidates as $path => $hash) {
            $file = $root . '/public/' . $path;
            if (hash_file('sha256', $file) !== $hash || !unlink($file)) {
                throw new RuntimeException('Cannot remove verified file: ' . $path);
            }
            $removed[] = $path;
        }
    } catch (Throwable $e) {
        foreach ($removed as $path) {
            if (!copy($backup . '/' . $path, $root . '/public/' . $path)) {
                fwrite(STDERR, 'Manual restore needed: ' . $path . PHP_EOL);
            }
        }
        throw $e;
    }
    echo 'Removed 7 PNG files from public/. DB unchanged by cleanup. Keep verified backup.' . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'STOP: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
