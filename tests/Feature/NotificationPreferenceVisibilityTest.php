<?php

namespace Tests\Feature;

use App\Services\NotificationCenter;
use Tests\Support\AuroraModuleTestCase;

final class NotificationPreferenceVisibilityTest extends AuroraModuleTestCase
{
    public function test_disabled_categories_hide_stored_notifications_without_deleting_history(): void
    {
        $this->preference(['gamification_level' => 'subtle', 'show_streak' => true]);
        $center = app(NotificationCenter::class);
        $enabled = array_fill_keys(NotificationCenter::GROUPS, true);
        $center->saveSettings($this->owner, $enabled);
        $types = [
            'task_tomorrow',
            'task_today',
            'task_overdue',
            'habit_due',
            'goal',
            'milestone',
            'badge',
            'level',
            'streak_badge',
            'motivation',
            'system',
        ];
        foreach ($types as $type) {
            $this->assertTrue($center->publish($this->owner, $type, 'visibility-test-' . $type));
        }
        $this->assertSame(count($types), $center->inbox($this->owner)->count());
        $center->saveSettings($this->owner, array_fill_keys(NotificationCenter::GROUPS, false));
        $this->assertSame(['system'], $center->inbox($this->owner)->pluck('type')->all());
        $this->assertSame(count($types), $this->owner->notifications()->count());
        $this->assertFalse($center->publish($this->owner, 'goal', 'disabled-new'));
        $center->saveSettings($this->owner, $enabled);
        $this->assertSame(count($types), $center->inbox($this->owner)->count());
    }

    public function test_disabled_category_is_not_in_unread_count_and_other_accounts_are_unchanged(): void
    {
        $center = app(NotificationCenter::class);
        $other = $this->onboardedUser();
        $this->assertTrue($center->publish($this->owner, 'goal', 'own-goal'));
        $this->assertTrue($center->publish($this->owner, 'system', 'own-system'));
        $this->assertTrue($center->publish($other, 'goal', 'other-goal'));
        $goal = $this->owner->notifications()->where('type', 'goal')->firstOrFail();
        $center->saveSettings($this->owner, ['achievements' => false]);
        $this->getJson('/lt/notifications/preview')->assertOk()->assertJsonPath('unread', 1);
        $this->postJson('/lt/notifications/' . $goal->id . '/open')->assertNotFound();
        $this->assertSame(1, $center->inbox($other)->count());
        $this->assertNull($goal->fresh()->read_at);
    }
}
