<?php

namespace Tests\Unit;

use App\Services\Admin\AdminStatisticsPrivacy;
use PHPUnit\Framework\TestCase;

final class AdminStatisticsPrivacyTest extends TestCase
{
    public function test_small_counts_and_small_complements_are_withheld(): void
    {
        $privacy = new AdminStatisticsPrivacy();
        $this->assertNull($privacy->count(4, 20));
        $this->assertNull($privacy->count(16, 20));
        $this->assertNull($privacy->count(20, 20));
        $this->assertSame(5, $privacy->count(5, 10));
        $this->assertFalse($privacy->distributionVisible(['a' => 6, 'b' => 4], 10));
        $this->assertTrue($privacy->distributionVisible(['a' => 5, 'b' => 5, 'c' => 0], 10));
    }

    public function test_small_dashboard_cohort_does_not_pass_raw_values_to_view(): void
    {
        $result = (new AdminStatisticsPrivacy())->statistics([
            'users' => 4,
            'activeUsers' => 3,
            'assessedUsers' => 2,
            'optedInUsers' => 1,
            'profiles' => ['player' => 2],
            'assessmentTotal' => 3,
            'repeatUsers' => 1,
        ]);
        $this->assertSame(4, $result['users']);
        $this->assertSame([], $result['profiles']);
        foreach (['activeUsers', 'assessedUsers', 'optedInUsers', 'assessmentTotal', 'repeatUsers'] as $key) {
            $this->assertNull($result[$key]);
        }
    }

    public function test_assessed_population_can_be_complete_but_small_repeat_group_is_hidden(): void
    {
        $privacy = new AdminStatisticsPrivacy();
        $raw = [
            'users' => 12,
            'activeUsers' => 6,
            'assessedUsers' => 12,
            'optedInUsers' => 6,
            'profiles' => ['player' => 6, 'achiever' => 6],
            'assessmentTotal' => 14,
            'repeatUsers' => 2,
        ];
        $result = $privacy->statistics($raw);
        $this->assertSame(12, $result['assessedUsers']);
        $this->assertSame($raw['profiles'], $result['profiles']);
        $this->assertNull($result['repeatUsers']);
        $this->assertNull($result['assessmentTotal']);
        $raw['profiles'] = ['player' => 11, 'achiever' => 1];
        $raw['repeatUsers'] = 6;
        $raw['assessmentTotal'] = 18;
        $result = $privacy->statistics($raw);
        $this->assertSame([], $result['profiles']);
        $this->assertSame(6, $result['repeatUsers']);
        $this->assertSame(18, $result['assessmentTotal']);
    }

    public function test_personalization_suppresses_entire_unsafe_distribution(): void
    {
        $privacy = new AdminStatisticsPrivacy();
        $raw = [
            'users' => 20,
            'gamification' => ['prominent' => 9, 'subtle' => 10, 'hidden' => 1],
            'xp' => ['system' => 10, 'manual' => 10],
            'allCategories' => 10,
            'customCategories' => 10,
            'categories' => [['name' => 'A', 'count' => 9]],
        ];
        $result = $privacy->personalization($raw, 20);
        $this->assertSame([], $result['gamification']);
        $this->assertSame($raw['xp'], $result['xp']);
        $this->assertSame([], $result['categories']);
        $this->assertNull($result['customCategories']);
        $raw['categories'] = [['name' => 'A', 'count' => 5]];
        $result = $privacy->personalization($raw, 20);
        $this->assertSame($raw['categories'], $result['categories']);
        $this->assertSame(10, $result['customCategories']);
        $result = $privacy->personalization($raw, 23);
        $this->assertNull($result['users']);
        $this->assertSame([], $result['xp']);
    }
}
