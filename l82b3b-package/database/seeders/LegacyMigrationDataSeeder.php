<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Frozen reference rows from the pre-baseline migration chain, not the production catalog. */
final class LegacyMigrationDataSeeder extends Seeder
{
    public function run(): void
    {
        $expected = ['coin_reward_settings' => 4, 'mascot_items' => 35, 'translation_groups' => 1, 'translations' => 534];
        $raw = file_get_contents(database_path('baseline/legacy-migration-data.json'));
        if ($raw === false) {
            throw new RuntimeException('Missing baseline reference data.');
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data) || array_keys($data) !== array_keys($expected)) {
            throw new RuntimeException('Unexpected baseline reference tables.');
        }

        DB::transaction(function () use ($data, $expected): void {
            foreach ($expected as $table => $count) {
                if (count($data[$table]) !== $count || DB::table($table)->exists()) {
                    throw new RuntimeException('Baseline seed requires an empty table: ' . $table);
                }
            }
            $timestamp = now()->toDateTimeString();
            foreach ($expected as $table => $count) {
                foreach (array_chunk($data[$table], 50) as $chunk) {
                    $rows = array_map(static fn (array $row): array => $row + [
                        'created_at' => $timestamp,
                        'updated_at' => $timestamp,
                    ], $chunk);
                    DB::table($table)->insert($rows);
                }
            }
        });
    }
}
