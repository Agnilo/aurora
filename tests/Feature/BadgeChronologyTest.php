<?php

namespace Tests\Feature;

use App\Models\Badge;
use App\Models\BadgeCategory;
use App\Services\BadgeCollectionService;
use Tests\Support\AuroraModuleTestCase;

class BadgeChronologyTest extends AuroraModuleTestCase
{
    public function test_earned_badges_are_newest_first_and_locked_badges_follow(): void
    {
        $category = BadgeCategory::create(['key' => 'task', 'label' => 'Tasks', 'active' => true]);
        $make = static fn(int $threshold): Badge => Badge::create([
            'badge_category_id' => $category->id,
            'key' => 'chronology_' . $threshold,
            'name' => 'Chronology ' . $threshold,
            'description' => 'Test badge',
            'condition' => ['tasks_completed' => $threshold],
        ]);
        $older = $make(1);
        $latest = $make(2);
        $undated = $make(3);
        $locked = $make(4);
        $this->owner->badges()->attach($latest->id, ['awarded_at' => '2026-12-04 10:00:00']);
        $this->owner->badges()->attach($older->id, ['awarded_at' => '2026-12-03 10:00:00']);
        $this->owner->badges()->attach($undated->id, ['awarded_at' => null]);

        $rows = app(BadgeCollectionService::class)->forUser($this->owner)['collection'];
        $this->assertSame([$latest->id, $older->id, $undated->id, $locked->id], $rows->pluck('badge.id')->all());
    }
}
