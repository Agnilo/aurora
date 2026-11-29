<?php

namespace Database\Seeders;

use App\Models\Badge;
use App\Models\BadgeCategory;
use App\Services\BadgeRules;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use RuntimeException;

class BadgeSeeder extends Seeder
{
    public function run(): void
    {
        $catalog = config('badge_catalog', []);
        if (!$catalog)
            throw new RuntimeException('Badge catalog is missing. Clear config cache.');
        $disk = Storage::disk('public');
        DB::transaction(function () use ($catalog, $disk) {
            $categories = [];
            foreach (BadgeRules::CATEGORIES as $key) {
                $categories[$key] = BadgeCategory::firstOrCreate(['key' => $key], [
                    'label' => 'badge_category.' . $key,
                    'active' => true,
                ]);
            }
            foreach ($catalog as $key => $entry) {
                $category = $entry['category'];
                $condition = $entry['condition'];
                if (
                    !isset($categories[$category]) || ($category === 'general'
                        ? BadgeRules::event($condition) === null : BadgeRules::threshold($category, $condition) === null)
                ) {
                    throw new RuntimeException('Invalid catalog badge: ' . $key);
                }
                $badge = Badge::firstOrNew(['key' => $key]);
                $path = 'badges/' . $key . '.png';
                $existing = $badge->icon_path;
                $placeholder = 'badges/aurora-placeholder.png';
                $icon = $disk->exists($path) ? $path : (
                    $existing && $existing !== 'badges/aurora-placeholder.svg' ? $existing : $placeholder
                );
                $badge->fill([
                    'badge_category_id' => $categories[$category]->id,
                    'name' => $entry['name'],
                    'description' => $entry['description'],
                    'condition' => $condition,
                    'icon_path' => $icon,
                ])->save();
            }
        });
        $this->command?->info(count($catalog) . ' catalog badges synchronized. Existing unrelated badges preserved.');
    }
}
