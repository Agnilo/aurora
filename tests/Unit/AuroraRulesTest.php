<?php

namespace Tests\Unit;

use App\Services\ActivityQuantity;
use App\Services\BadgeRules;
use PHPUnit\Framework\TestCase;

class AuroraRulesTest extends TestCase
{
    public function test_quantity_is_clamped_at_target_and_zero(): void
    {
        $this->assertSame(10, ActivityQuantity::next(9, 10, 3, 'increase'));
        $this->assertSame(0, ActivityQuantity::next(2, 10, 3, 'decrease'));
        $this->assertSame(7, ActivityQuantity::next(10, 10, 3, 'decrease'));
    }

    public function test_invalid_quantity_direction_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        ActivityQuantity::next(0, 10, 3, 'invalid');
    }

    public function test_badge_threshold_accepts_valid_and_legacy_rules(): void
    {
        $this->assertSame(5, BadgeRules::threshold('task', ['tasks_completed' => 5]));
        $this->assertSame(5, BadgeRules::threshold('task', '{"task_completed":5}'));
        foreach ([0, -1, 1.5, '01', true, null, 1000001] as $value) {
            $this->assertNull(BadgeRules::threshold('task', ['tasks_completed' => $value]));
        }
    }
}
