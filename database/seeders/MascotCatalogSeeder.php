<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

final class MascotCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $data = $this->read('data/mascot-catalog.json');
        if (array_keys($data) !== ['mascot_items', 'mascot_character_defaults']
            || count($data['mascot_items']) !== 69 || count($data['mascot_character_defaults']) !== 10) {
            throw new RuntimeException('Unexpected mascot catalog structure.');
        }
        DB::transaction(function () use ($data): void {
            $hasItems = DB::table('mascot_items')->exists();
            $hasDefaults = DB::table('mascot_character_defaults')->exists();
            // An initialized catalog is administrator-managed. Never synchronize over it.
            if ($hasItems && $hasDefaults) {
                return;
            }
            if ($hasDefaults || DB::table('users')->exists() || DB::table('user_mascot_items')->exists()
                || DB::table('user_mascots')->exists()) {
                throw new RuntimeException('Mascot catalog is partially configured or in use; no changes made.');
            }
            // Adopted databases retain their original migration history.
            // Future migrations after the baseline are allowed on new installations.
            $baseline = '2026_12_05_235900_create_aurora_baseline';
            $history = DB::table('migrations')->orderBy('migration')->pluck('migration')->all();
            if (($history[0] ?? null) !== $baseline) {
                throw new RuntimeException('Mascot catalog is not a fresh baseline; no changes made.');
            }
            if ($hasItems) {
                $legacy = $this->read('baseline/legacy-migration-data.json')['mascot_items'];
                $actual = DB::table('mascot_items')->orderBy('id')->get()->map(static fn ($row): array => (array) $row)->all();
                if ($this->normalize($legacy) !== $this->normalize($actual)) {
                    throw new RuntimeException('Legacy mascot catalog was modified; no changes made.');
                }
            }
            $this->validateCatalog($data);
            if ($hasItems) {
                DB::table('mascot_items')->delete();
            }
            foreach (array_chunk($data['mascot_items'], 40) as $rows) {
                DB::table('mascot_items')->insert($rows);
            }
            DB::table('mascot_character_defaults')->insert($data['mascot_character_defaults']);
        });
    }

    private function read(string $path): array
    {
        $raw = file_get_contents(database_path($path));
        if ($raw === false) {
            throw new RuntimeException('Missing mascot seed data: ' . $path);
        }
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
        if (!is_array($data)) {
            throw new RuntimeException('Invalid mascot seed data.');
        }
        return $data;
    }

    private function normalize(array $rows): array
    {
        $normalized = [];
        foreach ($rows as $row) {
            unset($row['created_at'], $row['updated_at']);
            ksort($row);
            $normalized[(int) $row['id']] = $row;
        }
        ksort($normalized);
        return $normalized;
    }

    private function validateCatalog(array $data): void
    {
        $items = [];
        $paths = [];
        foreach ($data['mascot_items'] as $row) {
            $key = $row['slot'] . ':' . $row['key'];
            if (isset($items[$key])) {
                throw new RuntimeException('Duplicate mascot key: ' . $key);
            }
            $items[$key] = $row;
            foreach (['layers', 'hair_colors'] as $field) {
                if ($row[$field] === null) {
                    continue;
                }
                $layers = json_decode($row[$field], true, 512, JSON_THROW_ON_ERROR);
                if (!is_array($layers)) {
                    throw new RuntimeException('Invalid mascot layer data: ' . $key);
                }
                array_walk_recursive($layers, static function ($path) use (&$paths): void {
                    if ($path === null) {
                        return;
                    }
                    if (!is_string($path) || !preg_match('~\Aimages/mascot/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\.png\z~D', $path)) {
                        throw new RuntimeException('Invalid mascot asset path.');
                    }
                    $paths[$path] = true;
                });
            }
        }
        $defaults = $data['mascot_character_defaults'];
        foreach (config('mascot.defaults', []) as $slot => $key) {
            if ($key !== null) {
                $defaults[] = ['character' => 'female', 'slot' => $slot, 'item_key' => $key];
            }
        }
        foreach ($defaults as $default) {
            $key = $default['slot'] . ':' . $default['item_key'];
            $item = $items[$key] ?? null;
            if (!$item || !(bool) $item['active'] || (int) $item['price'] !== 0
                || !in_array($item['compatibility'], ['mixed', $default['character']], true)) {
                throw new RuntimeException('Invalid mascot default: ' . $key);
            }
        }
        foreach (array_keys($paths) as $path) {
            $file = public_path($path);
            if (!is_file($file) || !is_readable($file) || (@getimagesize($file)[2] ?? null) !== IMAGETYPE_PNG) {
                throw new RuntimeException('Missing or invalid mascot PNG: ' . $path);
            }
        }
    }
}
