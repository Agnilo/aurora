<?php

namespace Tests\Audit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/** Explicitly invoked audit only; not part of the ordinary test suites. */
final class FreshSchemaAuditTest extends TestCase
{
    public function test_export_fresh_schema(): void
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

        // Only migrate a new, empty, in-memory database. Never run migrate:fresh.
        $exit = Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]);
        $this->assertSame(0, $exit, Artisan::output());

        $audit = [
            'schema' => DB::select('SELECT type, name, tbl_name, sql FROM sqlite_master WHERE sql IS NOT NULL ORDER BY type, name'),
            'migrations' => DB::table('migrations')->orderBy('id')->get()->all(),
            'foreign_key_violations' => DB::select('PRAGMA foreign_key_check'),
            'integrity' => DB::select('PRAGMA integrity_check'),
            'sqlite_version' => DB::selectOne('SELECT sqlite_version() AS version')->version,
        ];
        $json = json_encode($audit, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
        $path = base_path('aurora-schema-fresh.json');
        $this->assertNotFalse(file_put_contents($path, $json . PHP_EOL));
        $this->assertSame([], $audit['foreign_key_violations']);
        $this->assertSame('ok', $audit['integrity'][0]->integrity_check);
        fwrite(STDOUT, PHP_EOL . 'Fresh schema exported: ' . $path . PHP_EOL);
    }
}
