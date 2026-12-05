<?php

use Database\Seeders\LegacyMigrationDataSeeder;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::connection()->getDriverName() !== 'sqlite') {
            throw new RuntimeException('Aurora baseline currently supports SQLite only.');
        }

        $manifest = file_get_contents(database_path('baseline/legacy-migrations.json'));
        $fingerprint = file_get_contents(database_path('baseline/schema-fingerprint.txt'));
        $sql = file_get_contents(database_path('baseline/aurora-sqlite.sql'));
        if ($manifest === false || $fingerprint === false || $sql === false) {
            throw new RuntimeException('Baseline files are missing.');
        }
        $legacy = json_decode($manifest, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($legacy) || count($legacy) !== 89 || count(array_unique($legacy)) !== 89) {
            throw new RuntimeException('Invalid legacy migration manifest.');
        }
        // Both existing and freshly created databases must match the verified schema.
        $expected = trim($fingerprint);
        DB::transaction(function () use ($legacy, $expected, $sql): void {
            $objects = $this->schemaSql();
            $history = DB::table('migrations')->pluck('migration')->all();
            if ($objects === [] && $history === []) {
                DB::unprepared($sql);
                $this->assertSchema($expected);
                // Compatibility with the original 89 migrations; actual production seeders follow in L8.2C.
                (new LegacyMigrationDataSeeder())->run();
            } else {
                if (array_diff($legacy, $history) !== []) {
                    throw new RuntimeException('Cannot adopt baseline: legacy migration history is incomplete.');
                }
                $this->assertSchema($expected);
                // Never seed or rewrite an existing database; Laravel records this migration after success.
            }
            if (DB::select('PRAGMA foreign_key_check') !== []) {
                throw new RuntimeException('Cannot adopt baseline: foreign key violations detected.');
            }
        });
    }

    /** @return list<string> */
    private function schemaSql(): array
    {
        $rows = DB::select("SELECT sql FROM sqlite_master WHERE sql IS NOT NULL AND name NOT LIKE 'sqlite_%' AND tbl_name <> 'migrations'");
        $sql = array_map(static fn ($row): string => (string) $row->sql, $rows);
        sort($sql, SORT_STRING);
        return $sql;
    }

    private function assertSchema(string $expected): void
    {
        if (!hash_equals($expected, hash('sha256', implode("\n", $this->schemaSql())))) {
            throw new RuntimeException('Cannot adopt baseline: database schema differs from audited schema.');
        }
    }

    public function down(): void
    {
        // An existing DB may have adopted this baseline without creating any tables.
        // A destructive down() would silently delete its data.
        throw new RuntimeException('Aurora baseline is irreversible. Restore a verified backup to revert.');
    }
};
