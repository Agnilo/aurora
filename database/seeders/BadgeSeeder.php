<?php

namespace Database\Seeders;

use App\Services\BadgeRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

final class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $hasCategories = DB::table('badge_categories')->exists();
            $hasBadges = DB::table('badges')->exists();
            if ($hasCategories && $hasBadges) {
                return; // Existing administrator-managed catalog is never synchronized.
            }
            if ($hasCategories || $hasBadges) {
                throw new RuntimeException('Partially configured badge catalog; no rows changed.');
            }

            $raw = file_get_contents(database_path('data/badge-catalog.json'));
            if ($raw === false) {
                throw new RuntimeException('Missing badge catalog.');
            }
            $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);
            if (array_keys($data) !== ['badge_categories', 'badges'] || count($data['badge_categories']) !== 7 || count($data['badges']) !== 27) {
                throw new RuntimeException('Unexpected badge catalog structure.');
            }
            $categories = array_column($data['badge_categories'], 'key', 'id');
            $keys = array_values($categories);
            sort($keys);
            $expected = BadgeRules::CATEGORIES;
            sort($expected);
            if ($keys !== $expected) {
                throw new RuntimeException('Unexpected badge categories.');
            }
            $disk = Storage::disk('public');
            $icons = [];
            foreach ($data['badges'] as $badge) {
                $category = $categories[$badge['badge_category_id']] ?? null;
                $key = $badge['key'];
                $path = $badge['icon_path'];
                if (
                    $category === null || ($category === 'general'
                        ? BadgeRules::event($badge['condition']) === null
                        : BadgeRules::threshold($category, $badge['condition']) === null)
                ) {
                    throw new RuntimeException('Invalid badge rule: ' . $key);
                }
                if (!preg_match('/\A[a-z0-9_]+\z/', $key) || !preg_match('~\Abadges/[A-Za-z0-9_-]+\.png\z~', $path) || isset($icons[$path])) {
                    throw new RuntimeException('Invalid or duplicate badge icon: ' . $key);
                }
                $source = database_path('data/badge-icons/' . $key . '.png');
                if (!is_file($source) || (@getimagesize($source)[2] ?? null) !== IMAGETYPE_PNG) {
                    throw new RuntimeException('Missing or invalid packaged badge icon: ' . $key . '. Run export-badge-icons.php on the source project.');
                }
                $contents = file_get_contents($source);
                if ($contents === false) {
                    throw new RuntimeException('Cannot read badge icon: ' . $key);
                }
                if ($disk->exists($path) && $disk->get($path) !== $contents) {
                    throw new RuntimeException('Different badge icon already exists: ' . $path);
                }
                $icons[$path] = $contents;
            }
            // File copies are additive and can safely be reused if a later DB write fails.
            foreach ($icons as $path => $contents) {
                if (!$disk->exists($path) && !$disk->put($path, $contents)) {
                    throw new RuntimeException('Cannot install badge icon: ' . $path);
                }
            }
            DB::table('badge_categories')->insert($data['badge_categories']);
            DB::table('badges')->insert($data['badges']);
        });
    }
}
