<?php

namespace Tests\Audit;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class BaselineActivationTest extends TestCase
{
    private const COUNTS = ['coin_reward_settings' => 4, 'mascot_items' => 35, 'translation_groups' => 1, 'translations' => 534];

    private function migrateActive(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'sqlite', '--force' => true]), Artisan::output());
    }

    private function migrateArchive(): void
    {
        $this->assertSame(0, Artisan::call('migrate', ['--database' => 'sqlite', '--path' => ['database/migrations-archive'], '--force' => true]), Artisan::output());
        $this->assertSame(89, DB::table('migrations')->count());
    }

    private function assertReferenceRows(): void
    {
        $json = file_get_contents(database_path('baseline/legacy-migration-data.json'));
        $expected = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        foreach (self::COUNTS as $table => $count) {
            $this->assertSame($count, DB::table($table)->count());
            $rows = DB::table($table)->orderBy($table === 'coin_reward_settings' ? 'key' : 'id')->get()->map(static function ($row): array {
                $data = (array) $row;
                unset($data['created_at'], $data['updated_at']);
                ksort($data);
                return $data;
            })->all();
            $expectedRows = $expected[$table];
            foreach ($expectedRows as &$row) {
                ksort($row);
            }
            unset($row);
            $this->assertSame($expectedRows, $rows, 'Unexpected reference rows: ' . $table);
        }
    }

    private function assertIntegrity(): void
    {
        $this->assertSame([], DB::select('PRAGMA foreign_key_check'));
        $this->assertSame('ok', DB::selectOne('PRAGMA integrity_check')->integrity_check);
        $this->assertSame(62, (int) DB::selectOne("SELECT COUNT(*) AS n FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%' AND name <> 'migrations'")->n);
        $this->assertSame(67, (int) DB::selectOne("SELECT COUNT(*) AS n FROM sqlite_master WHERE type = 'index' AND sql IS NOT NULL")->n);
    }

    public function test_empty_database_uses_one_migration_and_original_reference_rows(): void
    {
        $this->migrateActive();
        $this->assertSame(1, DB::table('migrations')->count());
        $this->assertReferenceRows();
        $this->assertIntegrity();
        $this->assertSame(0, DB::table('users')->count());
        $this->migrateActive();
        $this->assertSame(1, DB::table('migrations')->count());
    }

    public function test_existing_database_adopts_without_overwriting_customized_data(): void
    {
        $this->migrateArchive();
        DB::table('coin_reward_settings')->where('key', 'goal_completed')->update(['coins' => 123]);
        DB::table('translations')->where('id', 1)->update(['value' => 'custom text']);
        DB::table('mascot_items')->where('id', 1)->update(['price' => 321]);
        DB::table('users')->insert(['name' => 'Synthetic audit', 'email' => 'audit@example.test', 'password' => 'not-a-real-password']);
        $before = [];
        foreach (array_merge(array_keys(self::COUNTS), ['users']) as $table) {
            $before[$table] = DB::table($table)->get()->map(static fn ($row) => (array) $row)->all();
        }
        $this->migrateActive();
        $this->assertSame(90, DB::table('migrations')->count());
        foreach ($before as $table => $rows) {
            $this->assertSame($rows, DB::table($table)->get()->map(static fn ($row) => (array) $row)->all());
        }
        $this->assertIntegrity();
    }

    public function test_incomplete_history_is_rejected_without_writing_reference_data(): void
    {
        $this->migrateArchive();
        DB::table('migrations')->where('id', 1)->delete();
        $path = glob(database_path('migrations/*_create_aurora_baseline.php'));
        $this->assertCount(1, $path);
        $migration = require $path[0];
        $before = DB::table('translations')->count();
        try {
            $migration->up();
            $this->fail('Incomplete history must be rejected.');
        } catch (\RuntimeException $error) {
            $this->assertStringContainsString('history is incomplete', $error->getMessage());
        }
        $this->assertSame($before, DB::table('translations')->count());
        $this->assertSame(88, DB::table('migrations')->count());
    }
}
