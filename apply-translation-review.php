<?php

declare(strict_types=1);

use App\Services\TranslationService;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\DB;

if (PHP_SAPI !== 'cli' || !in_array($argc, [1, 2], true) || ($argc === 2 && $argv[1] !== '--apply')) {
    fwrite(STDERR, "Usage: php apply-translation-review.php [--apply]\n");
    exit(1);
}
$apply = $argc === 2;
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();
try {
    $connection = DB::connection();
    $db = $connection->getDatabaseName();
    if ($connection->getDriverName() !== 'sqlite' || $db === ':memory:' || !is_file($db) || $app->environment('testing')) {
        throw new RuntimeException('This tool requires the existing on-disk SQLite database.');
    }
    echo "Database: " . realpath($db) . PHP_EOL;
    $changes = json_decode(file_get_contents(database_path('data/translation-review-patch.json')), true, 512, JSON_THROW_ON_ERROR);
    if (!is_array($changes) || count($changes) !== 181) {
        throw new RuntimeException('Unexpected review patch.');
    }
    $result = DB::transaction(function () use ($changes, $apply): array {
        $ready = [];
        $already = 0;
        $conflicts = [];
        $seen = [];
        foreach ($changes as $change) {
            $keys = array_intersect_key($change, array_flip(['group', 'key', 'language_code']));
            $key = implode('.', [$keys['language_code'], $keys['group'], $keys['key']]);
            if (isset($seen[$key]) || !in_array($keys['language_code'], ['lt', 'en'], true) || str_contains($change['value'], ';')) {
                throw new RuntimeException('Invalid review patch: ' . $key);
            }
            $seen[$key] = true;
            $rows = DB::table('translations')->where($keys)->get(['id', 'value']);
            if ($rows->count() !== 1 || (int) $rows[0]->id !== $change['id']) {
                $conflicts[] = $key . ' (missing or different ID)';
                continue;
            }
            $value = $rows[0]->value;
            if ($value === $change['value']) {
                $already++;
            } elseif ($value === $change['original']) {
                $ready[] = $change;
            } else {
                $conflicts[] = $key . ' (edited since export)';
            }
        }
        if ($conflicts !== []) {
            throw new RuntimeException("Review conflicts. No translations changed:\n" . implode("\n", $conflicts));
        }
        // Catch new or changed semicolon-containing translations outside the reviewed patch.
        $pendingIds = array_column($ready, 'id');
        $remaining = DB::table('translations')->whereIn('language_code', ['lt', 'en'])
            ->where('value', 'like', '%;%')->whereNotIn('id', $pendingIds)->get(['group', 'key', 'language_code']);
        if ($remaining->isNotEmpty()) {
            throw new RuntimeException('Additional LT/EN semicolons found outside the patch. No translations changed: ' . $remaining->toJson(JSON_UNESCAPED_UNICODE));
        }
        if ($apply) {
            foreach ($ready as $row) {
                $count = DB::table('translations')->where('id', $row['id'])->where('value', $row['original'])
                    ->update(['value' => $row['value'], 'updated_at' => now()->toDateTimeString()]);
                if ($count !== 1) {
                    throw new RuntimeException('Concurrent translation change detected. Transaction rolled back.');
                }
            }
            if (DB::table('translations')->whereIn('language_code', ['lt', 'en'])->where('value', 'like', '%;%')->exists()) {
                throw new RuntimeException('Semicolon check failed. Transaction rolled back.');
            }
        }
        return [count($ready), $already];
    });
    echo 'Ready: ' . $result[0] . '; already applied: ' . $result[1] . PHP_EOL;
    if ($apply) {
        app(TranslationService::class)->flushCache();
        echo "Review applied. LT/EN semicolons: 0. Translation cache cleared.\n";
    } else {
        echo "Dry run only. No translation data changed. Use --apply after making a backup.\n";
    }
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
