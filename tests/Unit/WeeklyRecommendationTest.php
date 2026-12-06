<?php

namespace Tests\Unit;

use App\Services\Preferences\WeeklyRecommendationService;
use PHPUnit\Framework\TestCase;

final class WeeklyRecommendationTest extends TestCase
{
    public function test_reflection_takes_priority_over_profile(): void
    {
        $result = (new WeeklyRecommendationService())->build(['selected' => ['focus']], ['level' => 'prominent', 'types' => ['player']]);
        $this->assertSame('reflection', $result['source']);
        $this->assertSame(['focus'], array_column($result['cards'], 'factor'));
        $this->assertSame('focus.index', $result['cards'][0]['route']);
    }

    public function test_profile_is_used_when_no_reflection_is_available(): void
    {
        $result = (new WeeklyRecommendationService())->build(['selected' => []], ['level' => 'subtle', 'types' => ['achiever', 'socializer']]);
        $this->assertSame('profile', $result['source']);
        $this->assertSame(['progress', 'community'], array_column($result['cards'], 'factor'));
    }

    public function test_none_and_unsure_are_not_overridden_by_profile(): void
    {
        foreach (['none', 'unsure'] as $factor) {
            $result = (new WeeklyRecommendationService())->build(['selected' => [$factor]], ['level' => 'prominent', 'types' => ['player']]);
            $this->assertSame(['source' => $factor, 'cards' => []], $result);
        }
    }

    public function test_hidden_mode_suppresses_game_recommendations(): void
    {
        $service = new WeeklyRecommendationService();
        $layout = ['level' => 'hidden', 'types' => ['player']];
        $result = $service->build(['selected' => ['xp', 'progress', 'badges', 'mascot']], $layout);
        $this->assertSame(['progress'], array_column($result['cards'], 'factor'));
        $this->assertSame(['source' => 'reflection_unavailable', 'cards' => []], $service->build(['selected' => ['mascot']], $layout));
        $this->assertSame(['source' => 'empty', 'cards' => []], $service->build([], $layout));
    }

    public function test_activity_counts_are_context_not_motivation(): void
    {
        $service = new WeeklyRecommendationService();
        $weekly = ['selected' => ['routine'], 'enabled' => true, 'sections' => [
            ['key' => 'mascot', 'count' => 100], ['key' => 'plans', 'count' => 3],
        ]];
        $layout = ['level' => 'prominent', 'types' => ['player']];
        $result = $service->build($weekly, $layout);
        $this->assertSame(['routine'], array_column($result['cards'], 'factor'));
        $this->assertSame(3, $result['cards'][0]['count']);
        $this->assertSame(['tab' => 'habits'], $result['cards'][0]['parameters']);
        $weekly['selected'] = [];
        $this->assertSame(['source' => 'empty', 'cards' => []], $service->build($weekly, ['level' => 'subtle', 'types' => []]));
    }

    public function test_disabled_or_expired_tracking_does_not_expose_counts(): void
    {
        $service = new WeeklyRecommendationService();
        $weekly = ['selected' => ['focus'], 'sections' => [['key' => 'focus', 'count' => 2]]];
        $layout = ['level' => 'subtle'];
        $this->assertNull($service->build($weekly + ['enabled' => false], $layout)['cards'][0]['count']);
        $this->assertNull($service->build($weekly + ['enabled' => true, 'outsideRetention' => true], $layout)['cards'][0]['count']);
        $this->assertSame(2, $service->build($weekly + ['enabled' => true], $layout)['cards'][0]['count']);
    }

    public function test_partial_retention_keeps_recommendations_without_misleading_weekly_totals(): void
    {
        $service = new WeeklyRecommendationService();
        $weekly = ['selected' => ['focus'], 'enabled' => true, 'sections' => [['key' => 'focus', 'count' => 3]]];
        $layout = ['level' => 'subtle', 'types' => ['player']];
        $partial = $service->build($weekly + ['partialRetention' => true], $layout);
        $this->assertSame('reflection', $partial['source']);
        $this->assertSame(['focus'], array_column($partial['cards'], 'factor'));
        $this->assertNull($partial['cards'][0]['count']);
        $this->assertSame(3, $service->build($weekly + ['partialRetention' => false], $layout)['cards'][0]['count']);
    }

    public function test_invalid_data_and_duplicate_factors_are_handled(): void
    {
        $result = (new WeeklyRecommendationService())->build(['selected' => ['focus', 'focus', [], 'unknown'], 'enabled' => true, 'sections' => [null, ['key' => 'focus', 'count' => '99']]], null);
        $this->assertSame(['focus'], array_column($result['cards'], 'factor'));
        $this->assertNull($result['cards'][0]['count']);
    }
}
