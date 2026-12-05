<?php

namespace Tests\Audit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Export only the reference rows created by the original migration chain. */
final class LegacyMigrationDataAuditTest extends TestCase
{
    public function test_export_reference_data_from_isolated_migrations(): void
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

        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'sqlite', '--path' => ['database/migrations-archive'], '--force' => true]), Artisan::output());
        $this->assertSame(89, DB::table('migrations')->count());
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->assertSame('ok', DB::selectOne('PRAGMA integrity_check')->integrity_check);

        $expected = [
            'coin_reward_settings' => 4,
            'mascot_items' => 35,
            'translation_groups' => 1,
            'translations' => 534,
        ];
        $sortKeys = [
            'coin_reward_settings' => 'key',
            'mascot_items' => 'id',
            'translation_groups' => 'id',
            'translations' => 'id',
        ];
        $data = [];
        foreach ($expected as $table => $count) {
            $rows = DB::table($table)->orderBy($sortKeys[$table])->get();
            $this->assertCount($count, $rows, 'Unexpected reference row count for ' . $table);
            $data[$table] = $rows->map(static fn($row) => (array) $row)->all();
        }
        // Ensure that no other application table contains unexpected seed rows.
        foreach (DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND name <> 'migrations'") as $table) {
            if (!array_key_exists($table->name, $expected)) {
                $this->assertSame(0, DB::table($table->name)->count(), 'Unexpected populated table: ' . $table->name);
            }
        }
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $path = base_path('aurora-legacy-migration-data.json');
        $this->assertNotFalse(file_put_contents($path, $json . PHP_EOL));
        fwrite(STDOUT, PHP_EOL . 'Exported 574 reference rows from isolated migrations: ' . $path . PHP_EOL);
    }
}
