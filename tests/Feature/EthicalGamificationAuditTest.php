<?php

namespace Tests\Feature;

use App\Services\NotificationCenter;
use Tests\Support\AuroraModuleTestCase;

class EthicalGamificationAuditTest extends AuroraModuleTestCase
{
    public function test_notification_opt_out_preserves_history_and_other_groups(): void
    {
        $this->preference(['gamification_level' => 'prominent', 'show_streak' => true]);
        $center = app(NotificationCenter::class);
        $all = array_fill_keys(NotificationCenter::GROUPS, true);
        $center->saveSettings($this->owner, $all);
        $types = ['task_today', 'habit_due', 'goal', 'level', 'motivation', 'system'];
        foreach ($types as $type) {
            $this->assertTrue($center->publish($this->owner, $type, 'audit-original'));
        }
        $this->assertEqualsCanonicalizing($types, $center->inbox($this->owner)->pluck('type')->all());

        foreach (array_combine(NotificationCenter::GROUPS, array_slice($types, 0, 5)) as $group => $type) {
            $center->saveSettings($this->owner, array_replace($all, [$group => false]));
            $this->assertFalse($center->publish($this->owner, $type, 'audit-blocked'));
            $this->assertEqualsCanonicalizing(array_values(array_diff($types, [$type])), $center->inbox($this->owner)->pluck('type')->all());
            $this->assertSame(6, $this->owner->notifications()->count());
            $center->saveSettings($this->owner, $all);
            $this->assertEqualsCanonicalizing($types, $center->inbox($this->owner)->pluck('type')->all());
        }
    }

    public function test_gamification_and_streak_preferences_filter_existing_and_new_notices(): void
    {
        $center = app(NotificationCenter::class);
        $center->saveSettings($this->owner, array_fill_keys(NotificationCenter::GROUPS, true));
        $this->preference(['gamification_level' => 'prominent', 'show_streak' => true]);
        $types = ['level', 'badge', 'streak_badge', 'goal', 'system'];
        foreach ($types as $type) {
            $this->assertTrue($center->publish($this->owner, $type, 'audit-visible'));
        }
        $this->preference(['show_streak' => false]);
        $this->assertFalse($center->publish($this->owner, 'streak_badge', 'audit-hidden-streak'));
        $this->assertEqualsCanonicalizing(['level', 'badge', 'goal', 'system'], $center->inbox($this->owner)->pluck('type')->all());

        $this->preference(['gamification_level' => 'hidden']);
        $this->assertFalse($center->publish($this->owner, 'level', 'audit-hidden-level'));
        $this->assertEqualsCanonicalizing(['goal', 'system'], $center->inbox($this->owner)->pluck('type')->all());
        $this->assertSame(5, $this->owner->notifications()->count());

        $this->preference(['gamification_level' => 'subtle', 'show_streak' => true]);
        $this->assertEqualsCanonicalizing($types, $center->inbox($this->owner)->pluck('type')->all());
    }
}
