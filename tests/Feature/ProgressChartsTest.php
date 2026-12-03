<?php

namespace Tests\Feature;

use App\Services\PersonalProgressService;
use App\Services\ProgressChartsService;
use Carbon\CarbonImmutable;
use Tests\Support\AuroraModuleTestCase;

class ProgressChartsTest extends AuroraModuleTestCase
{
    public function test_year_uses_month_buckets_and_preserves_day_totals(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $this->task(['completed_at' => '2026-01-03 09:00:00']);
            $this->task(['completed_at' => '2026-11-23 09:00:00']);
            $this->task(['completed_at' => '2025-11-23 09:00:00']);
            $this->task(['completed_at' => '2026-11-23 09:00:00', 'user_id' => $this->onboardedUser()->id]);
            $result = app(PersonalProgressService::class)->pageData($this->owner, 'year', '2026-11-25');
            $this->assertSame('year', $result['period']);
            $this->assertCount(365, $result['days']);
            $this->assertCount(12, $result['activityBars']);
            $this->assertSame(2, $result['taskCount']);
            $this->assertSame(2, $result['activeDays']);
            $this->assertSame(1, $result['activityBars'][0]['tasks']);
            $this->assertSame(1, $result['activityBars'][10]['tasks']);
            $this->assertTrue($result['activityBars'][11]['future']);
            $this->assertNull($result['next']);
        } finally {
            $this->travelBack();
        }
    }

    public function test_radar_shares_use_visible_category_total(): void
    {
        $result = app(ProgressChartsService::class)->balance([
            ['name' => 'A', 'activities' => 3],
            ['name' => 'B', 'activities' => 1],
            ['name' => 'C', 'activities' => 0],
        ]);
        $this->assertTrue($result['radar']);
        $this->assertSame(4, $result['total']);
        $this->assertEquals(75, $result['rows'][0]['share']);
        $this->assertEquals(25, $result['rows'][1]['share']);
        $this->assertFalse(app(ProgressChartsService::class)->balance([['name' => 'A', 'activities' => 1]])['radar']);
        $this->assertFalse(app(ProgressChartsService::class)->balance([])['radar']);
    }

    public function test_xp_series_omits_future_dates_and_supports_negative_values(): void
    {
        $charts = app(ProgressChartsService::class);
        $date = CarbonImmutable::parse('2026-11-23');
        $buckets = $charts->buckets([
            ['date' => $date, 'tasks' => 1, 'habits' => 2, 'future' => false],
            ['date' => $date->addDay(), 'tasks' => 0, 'habits' => 0, 'future' => false],
            ['date' => $date->addDays(2), 'tasks' => 0, 'habits' => 0, 'future' => true],
        ], ['2026-11-23' => 20, '2026-11-24' => -5], 'week', 'lt');
        $series = $charts->series($buckets);
        $this->assertSame(-5, $series['min']);
        $this->assertSame(20, $series['max']);
        $this->assertCount(2, $series['markers']);
        $this->assertSame(4, $series['habits'][0]['intensity']);
        $this->assertTrue($series['habits'][2]['future']);
    }

    public function test_goal_chart_is_lifetime_and_hidden_mode_excludes_xp_chart_data(): void
    {
        $this->goal(['is_completed' => true]);
        $this->goal(['is_completed' => false]);
        $this->goal(['user_id' => $this->onboardedUser()->id, 'is_completed' => true]);
        $this->preference(['gamification_level' => 'hidden']);
        $result = app(PersonalProgressService::class)->pageData($this->owner, 'week', null);
        $this->assertSame(2, $result['goalChart']['total']);
        $this->assertSame(1, $result['goalChart']['completed']);
        $this->assertEquals(50, $result['goalChart']['percent']);
        $this->assertFalse($result['showGame']);
        $this->assertSame(0, array_sum(array_column($result['activityBars'], 'xp')));
        $this->assertSame([], $result['seriesChart']['markers']);
    }
}
