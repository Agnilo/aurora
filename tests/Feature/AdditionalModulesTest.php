<?php

namespace Tests\Feature;

use App\Models\{FocusSession, User};
use App\Services\{CommunityActivityService, FocusTimerService, LeaderboardService, NotificationCenter, PersonalProgressService, PlanningCalendarService, ProfileService};
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class AdditionalModulesTest extends AuroraModuleTestCase
{
    #[DataProvider('calendarRanges')]
    public function test_calendar_date_boundaries(string $date, string $view, string $start, string $end): void
    {
        [$from, $to] = app(PlanningCalendarService::class)->range(CarbonImmutable::parse($date), $view);
        $this->assertSame($start, $from->toDateString());
        $this->assertSame($end, $to->toDateString());
    }
    public static function calendarRanges(): array
    {
        return ['day' => ['2024-02-29', 'day', '2024-02-29', '2024-02-29'], 'week across year' => ['2026-01-01', 'week', '2025-12-29', '2026-01-04'], 'leap month' => ['2024-02-15', 'month', '2024-01-29', '2024-03-03'], 'six-week month' => ['2026-08-15', 'month', '2026-07-27', '2026-09-06']];
    }

    public function test_calendar_excludes_foreign_archived_and_hidden_category_tasks(): void
    {
        $date = '2026-11-25';
        $this->task(['title' => 'Visible own', 'scheduled_on' => $date]);
        $this->task(['title' => 'Archived own', 'scheduled_on' => $date, 'archived_at' => now()]);
        $this->task(['title' => 'Hidden category', 'scheduled_on' => $date, 'category_id' => $this->otherArea->id]);
        $this->task(['title' => 'Foreign task', 'scheduled_on' => $date, 'user_id' => $this->onboardedUser()->id]);
        $result = app(PlanningCalendarService::class)->build($this->owner, collect([$this->area]), ['date' => $date, 'view' => 'day', 'type' => 'task'], 'lt');
        $this->assertCount(1, $result['days'][$date]['events']);
        $this->assertSame('Visible own', $result['days'][$date]['events'][0]['title']);
    }

    public function test_progress_counts_completed_activities_only_for_owner_and_period(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $this->task(['completed_at' => '2026-11-23 09:00:00']);
            $this->task(['completed_at' => '2026-11-23 10:00:00']);
            $this->task(['completed_at' => '2026-11-01 10:00:00']);
            $this->task(['completed_at' => '2026-11-24 10:00:00', 'user_id' => $this->onboardedUser()->id]);
            $this->task();
            $habit = $this->habit();
            $habit->completions()->create(['period_start' => '2026-11-24', 'completed_at' => '2026-11-24 10:00:00', 'awarded_xp' => 5, 'category_id' => $this->area->id]);
            $data = app(PersonalProgressService::class)->pageData($this->owner, 'week', '2026-11-25');
            $this->assertSame(2, $data['taskCount']);
            $this->assertSame(1, $data['habitCount']);
            $this->assertSame(2, $data['activeDays']);
            $this->assertSame(3, $data['totals']['tasks']);
            $this->assertCount(7, $data['days']);
            $this->assertSame(2, $data['chartMax']);
        } finally {
            $this->travelBack();
        }
    }

    public function test_progress_hidden_mode_excludes_reward_history(): void
    {
        $this->preference(['gamification_level' => 'hidden']);
        $data = app(PersonalProgressService::class)->pageData($this->owner, 'month', null);
        $this->assertFalse($data['showGame']);
        $this->assertFalse($data['showStreak']);
        $this->assertNull($data['game']);
        $this->assertSame(0, $data['xp']);
        $this->assertSame(0, $data['coins']);
        $this->assertTrue($data['coinHistory']->isEmpty());
    }

    public function test_focus_timer_preserves_remaining_time_when_paused_and_finishes_once(): void
    {
        $timer = app(FocusTimerService::class);
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $timer->state($this->owner, ['action' => 'settings', 'settings' => ['work_minutes' => 1, 'short_minutes' => 1, 'long_minutes' => 2]]);
            $active = $timer->state($this->owner, ['action' => 'start', 'mode' => 'work'])['active'];
            $this->assertSame(60, $active['remaining']);
            $this->travel(20)->seconds();
            $active = $timer->state($this->owner, ['action' => 'pause', 'id' => $active['id'], 'revision' => $active['revision']])['active'];
            $this->assertSame(40, $active['remaining']);
            $this->travel(30)->seconds();
            $this->assertSame(40, $timer->state($this->owner)['active']['remaining']);
            $active = $timer->state($this->owner, ['action' => 'resume', 'id' => $active['id'], 'revision' => $active['revision']])['active'];
            $this->travel(41)->seconds();
            $finished = $timer->state($this->owner);
            $this->assertNull($finished['active']);
            $this->assertSame('completed', $finished['finished']['status']);
            $this->assertSame(60, $finished['stats']['today_seconds']);
            $this->assertSame(1, $finished['stats']['today_rounds']);
            $this->assertNull($timer->state($this->owner)['finished']);
            $this->assertSame(1, FocusSession::where('user_id', $this->owner->id)->count());
        } finally {
            $this->travelBack();
        }
    }

    public function test_focus_cannot_start_on_foreign_task(): void
    {
        $task = $this->task(['user_id' => $this->onboardedUser()->id]);
        $this->postJson('/lt/focus/action', ['action' => 'start', 'mode' => 'work', 'task_id' => $task->id])->assertUnprocessable()->assertJsonValidationErrors('task_id');
        $this->assertSame(0, FocusSession::where('user_id', $this->owner->id)->count());
    }

    public function test_focus_settings_cannot_change_while_running(): void
    {
        $timer = app(FocusTimerService::class);
        $before = $timer->state($this->owner, ['action' => 'start', 'mode' => 'work']);
        $after = $timer->state($this->owner, ['action' => 'settings', 'settings' => ['work_minutes' => 99, 'short_minutes' => 5, 'long_minutes' => 10]]);
        $this->assertTrue($after['conflict']);
        $this->assertSame($before['settings'], $after['settings']);
    }

    public function test_notifications_are_idempotent_and_respect_settings(): void
    {
        $center = app(NotificationCenter::class);
        $this->assertTrue($center->publish($this->owner, 'goal', 'event-one', ['name' => 'Goal']));
        $this->assertFalse($center->publish($this->owner, 'goal', 'event-one', ['name' => 'Goal']));
        $center->saveSettings($this->owner, ['achievements' => false]);
        $this->assertFalse($center->publish($this->owner, 'goal', 'event-two', ['name' => 'Goal']));
        $this->assertSame(0, $center->inbox($this->owner)->count());
        $this->assertSame(1, $this->owner->notifications()->where('type', 'goal')->count());
    }

    public function test_hidden_mode_filters_new_and_previously_stored_game_notifications(): void
    {
        $center = app(NotificationCenter::class);
        $this->assertTrue($center->publish($this->owner, 'level', 'level-2', ['level' => 2]));
        $this->preference(['gamification_level' => 'hidden']);
        $this->assertFalse($center->publish($this->owner, 'level', 'level-3', ['level' => 3]));
        $this->assertSame(0, $center->inbox($this->owner)->count());
        $this->assertSame(1, $this->owner->notifications()->count());
    }

    public function test_notifications_cannot_be_opened_or_dismissed_by_another_user(): void
    {
        $center = app(NotificationCenter::class);
        $other = $this->onboardedUser();
        $center->publish($other, 'goal', 'private', ['name' => 'Private']);
        $item = $other->notifications()->firstOrFail();
        $this->postJson('/lt/notifications/' . $item->id . '/open')->assertNotFound();
        $this->postJson('/lt/notifications/' . $item->id . '/dismiss')->assertNotFound();
        $this->assertNull($item->fresh()->read_at);
        $this->assertNull($item->fresh()->dismissed_at);
    }

    public function test_dismissed_notification_is_removed_from_inbox_not_from_database(): void
    {
        $center = app(NotificationCenter::class);
        $center->publish($this->owner, 'goal', 'one', ['name' => 'Goal']);
        $item = $this->owner->notifications()->firstOrFail();
        $this->post('/lt/notifications/' . $item->id . '/dismiss')->assertRedirect();
        $this->assertNotNull($item->fresh()->dismissed_at);
        $this->assertSame(0, $center->inbox($this->owner)->count());
    }

    public function test_community_participation_is_optional_and_private_activity_not_ranked(): void
    {
        $other = $this->onboardedUser();
        $profile = app(ProfileService::class);
        $this->assertFalse($profile->participates($this->owner));
        $profile->setParticipation($this->owner, true);
        $this->task(['completed_at' => now()]);
        $this->task(['completed_at' => now(), 'user_id' => $other->id]);
        $data = app(LeaderboardService::class)->pageData($this->owner, 'weekly', 'activities');
        $this->assertSame(1, $data['membersCount']);
        $this->assertSame(1, $data['communityActivities']);
        $this->assertSame([$this->owner->id], array_column($data['ranking'], 'user_id'));
        $profile->setParticipation($this->owner, false);
        $this->assertFalse(app(LeaderboardService::class)->pageData($this->owner, 'weekly', 'activities')['participates']);
    }

    public function test_equal_community_scores_share_rank_and_zero_scores_are_excluded(): void
    {
        $rank = CommunityActivityService::rank([1 => ['activities' => 5], 2 => ['activities' => 5], 3 => ['activities' => 2], 4 => ['activities' => 0]], 'activities');
        $this->assertSame([1, 1, 3], array_column($rank, 'rank'));
        $this->assertSame([1, 2, 3], array_column($rank, 'user_id'));
    }
}
