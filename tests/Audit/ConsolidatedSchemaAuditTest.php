<?php

namespace Tests\Audit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use PDO;
use Tests\TestCase;

/** Explicit audit: never connects to or modifies the normal application database. */
final class ConsolidatedSchemaAuditTest extends TestCase
{
    public function test_candidate_matches_all_current_migrations(): void
    {
        $this->assertSame('testing', app()->environment());
        $this->assertSame('sqlite', config('database.default'));
        $this->assertSame(':memory:', config('database.connections.sqlite.database'));
        $this->assertEmpty(config('database.connections.sqlite.url'));
        $databases = DB::select('PRAGMA database_list');
        $this->assertCount(1, $databases);
        $this->assertSame('main', $databases[0]->name);
        $this->assertSame('', $databases[0]->file);
        $this->assertSame([], DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"));

        $exit = Artisan::call('migrate', ['--database' => 'sqlite', '--path' => ['database/migrations-archive'], '--force' => true]);
        $this->assertSame(0, $exit, Artisan::output());
        $this->assertSame(89, DB::table('migrations')->count());
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->assertSame('ok', DB::selectOne('PRAGMA integrity_check')->integrity_check);

        $query = "SELECT type, name, tbl_name, sql FROM sqlite_master WHERE sql IS NOT NULL AND tbl_name NOT IN ('sqlite_sequence', 'migrations') ORDER BY type, name";
        $migrated = array_map(static fn($row) => (array) $row, DB::select($query));

        // Independent, empty database: no Laravel schema loading or real database file.
        $candidate = new PDO('sqlite::memory:', null, null, [PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION]);
        $candidate->exec('PRAGMA foreign_keys = ON');
        $path = database_path('baseline/aurora-sqlite.sql');
        $sql = file_get_contents($path);
        $this->assertIsString($sql);
        $candidate->exec($sql);
        $statement = $candidate->query($query);
        $this->assertNotFalse($statement);
        $schema = $statement->fetchAll(PDO::FETCH_ASSOC);
        $this->assertSame($migrated, $schema, 'Baseline differs from current migration chain.');
        $tables = array_values(array_filter($schema, static fn($row) => $row['type'] === 'table'));
        $indexes = array_values(array_filter($schema, static fn($row) => $row['type'] === 'index'));
        $this->assertCount(62, $tables);
        $this->assertCount(67, $indexes);
        $this->assertSame([], $candidate->query('PRAGMA foreign_key_check')->fetchAll(PDO::FETCH_ASSOC));
        $this->assertSame('ok', $candidate->query('PRAGMA integrity_check')->fetchColumn());

        // Identify data still supplied by old migrations before replacing them.
        // Only table names and counts are exported, never row contents.
        $migrationSeedCounts = [];
        foreach ($tables as $table) {
            $name = $table['name'];
            $count = DB::table($name)->count();
            if ($count > 0) {
                $migrationSeedCounts[$name] = $count;
            }
            $quoted = '"' . str_replace('"', '""', $name) . '"';
            $this->assertSame(0, (int) $candidate->query('SELECT COUNT(*) FROM ' . $quoted)->fetchColumn());
        }
        $report = [
            'schema_matches' => true,
            'migration_count' => 89,
            'application_tables' => count($tables),
            'explicit_indexes' => count($indexes),
            'candidate_sha256' => hash('sha256', $sql),
            'migration_seeded_table_counts' => $migrationSeedCounts,
            'foreign_key_violations' => 0,
            'integrity' => 'ok',
        ];
        $json = json_encode($report, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $this->assertNotFalse(file_put_contents(base_path('aurora-baseline-audit.json'), $json . PHP_EOL));
        fwrite(STDOUT, PHP_EOL . $json . PHP_EOL);
    }
}
