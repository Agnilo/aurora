<?php

namespace Tests\Feature;

use App\Services\DashboardService;
use App\Services\LevelsService;
use App\Services\Preferences\StreakVisibilityService;
use Tests\Support\AuroraModuleTestCase;

class ProgressAccuracyTest extends AuroraModuleTestCase
{
    public function test_level_progress_resets_and_keeps_cumulative_xp(): void
    {
        $game = $this->owner->gameDetails;
        LevelsService::syncTotalXp($game, 100);
        $this->assertSame(['earned' => 0, 'required' => 150, 'percent' => 0.0, 'remaining' => 150], LevelsService::levelProgress($game));
        LevelsService::syncTotalXp($game, 175);
        $this->assertSame(['earned' => 75, 'required' => 150, 'percent' => 50.0, 'remaining' => 75], LevelsService::levelProgress($game));
        $this->assertEquals(175, $game->fresh()->xp);
        $this->assertSame(50.0, $game->xp_percent);
        LevelsService::syncTotalXp($game, 250);
        $this->assertSame(['earned' => 0, 'required' => 200, 'percent' => 0.0, 'remaining' => 200], LevelsService::levelProgress($game));
        LevelsService::syncTotalXp($game, 200);
        $this->assertSame(['earned' => 0, 'required' => 200, 'percent' => 0.0, 'remaining' => 250], LevelsService::levelProgress($game));
        $this->assertEquals(3, $game->fresh()->level);
    }

    public function test_weekly_habits_do_not_affect_daily_ratio(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $this->preference(['xp_mode' => 'manual']);
            $today = today('Europe/Vilnius')->toDateString();
            $this->task(['scheduled_on' => $today, 'completed_at' => now()]);
            $daily = $this->habit();
            $daily->completions()->create(['period_start' => $daily->period(), 'completed_at' => now(), 'category_id' => $this->area->id, 'awarded_xp' => 5]);
            $weekly = $this->habit(['frequency' => 'weekly']);
            $this->habit(['frequency' => 'weekly']);
            $this->habit(['frequency' => 'weekly', 'category_id' => $this->otherArea->id]);
            $this->habit(['frequency' => 'weekly', 'starts_on' => '2026-12-01']);
            $weekly->completions()->create(['period_start' => $weekly->period(), 'completed_at' => now()->subDay(), 'category_id' => $this->area->id, 'awarded_xp' => 5]);
            $data = app(DashboardService::class)->build($this->owner, [$this->area->id], 'active', null, app(StreakVisibilityService::class));
            $this->assertSame(1, $data['dailyHabitTotal']);
            $this->assertSame(1, $data['dailyHabitDone']);
            $this->assertSame(2, $data['dailyTotal']);
            $this->assertSame(2, $data['dailyDone']);
            $this->assertSame(100, $data['dailyPercent']);
            $this->assertSame(2, $data['weeklyHabitTotal']);
            $this->assertSame(1, $data['weeklyHabitDone']);
            $this->assertSame(50, $data['weeklyHabitPercent']);
        } finally {
            $this->travelBack();
        }
    }
}
