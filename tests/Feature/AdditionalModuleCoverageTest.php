<?php

namespace Tests\Feature;

use App\Models\{Badge, BadgeCategory, FocusSession};
use App\Rules\{PasswordBytes, PasswordRequirements};
use App\Services\{BadgeCollectionService, FocusHistoryService, HabitCalendarService, NotificationCenter, ProfileService};
use Carbon\CarbonImmutable;
use Illuminate\Http\{Request, UploadedFile};
use Illuminate\Support\Facades\{Storage, Validator};
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class AdditionalModuleCoverageTest extends AuroraModuleTestCase
{
    public function test_reminders_are_idempotent_and_exclude_completed_archived_hidden_and_foreign_items(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $this->preference(['priority_category_ids' => [$this->area->id], 'motivation_remind_at' => now()->subHour()]);
            $center = app(NotificationCenter::class);
            $center->saveSettings($this->owner, ['habits' => true]);
            foreach ([-1, 0, 1] as $offset)
                $this->task(['scheduled_on' => now()->addDays($offset)->toDateString(), 'title' => 'Due ' . $offset]);
            $this->task(['scheduled_on' => now()->subDays(2)->toDateString()]);
            $this->task(['scheduled_on' => now()->toDateString(), 'completed_at' => now()]);
            $this->task(['scheduled_on' => now()->toDateString(), 'archived_at' => now()]);
            $this->task(['scheduled_on' => now()->toDateString(), 'category_id' => $this->otherArea->id]);
            $this->task(['scheduled_on' => now()->toDateString(), 'user_id' => $this->onboardedUser()->id]);
            $this->habit(['title' => 'Due habit']);
            $done = $this->habit(['title' => 'Done habit']);
            $done->completions()->create(['period_start' => $done->period(), 'completed_at' => now(), 'category_id' => $this->area->id, 'awarded_xp' => 5]);
            $this->habit(['weekdays' => [1]]);
            $this->habit(['category_id' => $this->otherArea->id]);
            $center->refreshReminders($this->owner);
            $center->refreshReminders($this->owner);
            $this->assertEqualsCanonicalizing(['task_overdue', 'task_today', 'task_tomorrow', 'habit_due', 'motivation'], $center->inbox($this->owner)->pluck('type')->all());
            $this->assertSame(5, $this->owner->notifications()->count());
        } finally {
            $this->travelBack();
        }
    }

    public static function notificationKinds(): array
    {
        return [
            ['task_today', 'lucide-calendar-clock', 'gold', 'tasks'],
            ['task_tomorrow', 'lucide-calendar-clock', 'gold', 'tasks'],
            ['task_overdue', 'lucide-alert-circle', 'danger', 'tasks'],
            ['habit_due', 'lucide-repeat', 'pink', 'habits'],
            ['badge', 'lucide-award', 'purple', 'badges'],
            ['level', 'lucide-star', 'gold', 'dashboard'],
            ['goal', 'lucide-target', 'green', 'goals'],
            ['milestone', 'lucide-flag', 'green', 'goals'],
            ['motivation', 'lucide-clipboard-list', 'blue', 'motivation'],
            ['custom', 'lucide-info', 'neutral', 'notifications'],
        ];
    }

    #[DataProvider('notificationKinds')]
    public function test_notification_presentation_and_safe_fallback_destination(string $type, string $icon, string $tone, string $destination): void
    {
        $center = app(NotificationCenter::class);
        $center->saveSettings($this->owner, ['habits' => true]);
        $this->assertTrue($center->publish($this->owner, $type, 'coverage-event', []));
        $item = $this->owner->notifications()->firstOrFail();
        $presentation = $center->presentation($item);
        $this->assertSame($icon, $presentation['icon']);
        $this->assertSame($tone, $presentation['tone']);
        $this->assertNotEmpty($presentation['title']);
        [$ltPath, $enPath] = match ($destination) {
            'tasks' => ['/lt/planai/uzduotys', '/en/plans?tab=tasks'],
            'habits' => ['/lt/planai/iprociai', '/en/plans?tab=habits'],
            'badges' => ['/lt/profilis/zenkliukai', '/en/profile/badges'],
            'dashboard' => ['/lt/pradzia', '/en/dashboard'],
            'goals' => ['/lt/tikslai', '/en/goals'],
            'motivation' => ['/lt/motyvacija', '/en/motivation'],
            'notifications' => ['/lt/pranesimai', '/en/notifications'],
            default => throw new \LogicException('Unknown notification destination: ' . $destination),
        };
        $base = rtrim(url('/'), '/');
        $this->assertSame($base . $ltPath, $center->destination($this->owner, $item, 'lt'));
        $this->assertSame($base . $enPath, $center->destination($this->owner, $item, 'en'));
    }

    public function test_notification_open_marks_read_and_does_not_redirect_to_foreign_object(): void
    {
        $center = app(NotificationCenter::class);
        $task = $this->task();
        $foreign = $this->task(['user_id' => $this->onboardedUser()->id]);
        $center->publish($this->owner, 'task_today', 'own', ['task_id' => $task->id]);
        $own = $this->owner->notifications()->firstOrFail();
        $this->post('/lt/notifications/' . $own->id . '/open')->assertRedirect(route('tasks.edit', ['locale' => 'lt', 'task' => $task]));
        $this->assertNotNull($own->fresh()->read_at);
        $center->publish($this->owner, 'task_today', 'foreign', ['task_id' => $foreign->id]);
        $other = $this->owner->notifications()->whereKeyNot($own->id)->firstOrFail();
        $this->assertSame(route('plans.index', ['locale' => 'lt', 'tab' => 'tasks']), $center->destination($this->owner, $other, 'lt'));
        $this->assertNull($other->fresh()->read_at);
    }

    public function test_notification_settings_and_read_all_only_affect_the_authenticated_user(): void
    {
        $center = app(NotificationCenter::class);
        $other = $this->onboardedUser();
        $center->publish($this->owner, 'goal', 'own-one');
        $center->publish($this->owner, 'goal', 'own-two');
        $center->publish($other, 'goal', 'foreign');
        $this->get('/lt/notifications?filter=unread')->assertOk()->assertViewHas('unread', 2);
        $this->getJson('/lt/notifications/preview?filter=unread')->assertOk()->assertJsonPath('unread', 2);
        $this->postJson('/lt/notifications/read-all')->assertOk()->assertJsonPath('unread', 0);
        $this->assertSame(0, $this->owner->notifications()->whereNull('read_at')->count());
        $this->assertSame(1, $other->notifications()->whereNull('read_at')->count());
        $this->get('/lt/notifications/settings')->assertOk();
        $settings = array_fill_keys(NotificationCenter::GROUPS, false);
        $this->post('/lt/notifications/settings', $settings)->assertSessionHasNoErrors()->assertRedirect();
        $this->assertSame($settings, $center->settings($this->owner));
        $this->assertTrue($center->settings($other)['deadlines']);
        $this->postJson('/lt/notifications/settings', ['habits' => true])->assertUnprocessable();
        $this->assertSame($settings, $center->settings($this->owner));
    }

    public function test_daily_habit_calendar_represents_all_six_states(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $habit = $this->habit(['starts_on' => '2026-11-23', 'weekdays' => [1, 2, 3, 4, 5], 'quantity_target' => 5]);
            $habit->completions()->create(['period_start' => '2026-11-23', 'completed_at' => '2026-11-23 12:00:00', 'category_id' => $this->area->id, 'awarded_xp' => 5, 'quantity_progress' => 5]);
            $habit->completions()->create(['period_start' => '2026-11-24', 'category_id' => $this->area->id, 'awarded_xp' => 0, 'quantity_progress' => 2]);
            $days = array_map(fn($i) => CarbonImmutable::parse('2026-11-23')->addDays($i), range(0, 6));
            $service = app(HabitCalendarService::class);
            $cells = $service->row($habit->fresh()->load('completions'), $days)['cells'];
            $this->assertSame(['done', 'partial', 'pending', 'future', 'future', 'unscheduled', 'unscheduled'], array_column($cells, 'state'));
            $this->assertSame('2/5', $cells[1]['quantity']);
            $this->assertTrue($cells[2]['actionable']);
            $this->assertFalse($cells[3]['actionable']);
            $this->assertNull($cells[5]['quantity']);
            $habit->completions()->whereDate('period_start', '2026-11-24')->delete();
            $cells = $service->row($habit->fresh()->load('completions'), $days)['cells'];
            $this->assertSame('missed', $cells[1]['state']);
        } finally {
            $this->travelBack();
        }
    }

    public function test_weekly_calendar_has_one_actionable_cell_and_excludes_other_users(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $habit = $this->habit(['frequency' => 'weekly', 'starts_on' => '2026-11-23']);
            $this->habit(['user_id' => $this->onboardedUser()->id]);
            $archived = $this->habit(['archived_at' => now()]);
            $request = Request::create('/lt/plans', 'GET', ['week' => '2026-11-25']);
            $request->setUserResolver(fn() => $this->owner);
            $service = app(HabitCalendarService::class);
            $data = $service->build($request, [$this->area->id], 'active');
            $this->assertSame('2026-11-23', $data['start']->toDateString());
            $this->assertSame('2026-11-29', $data['end']->toDateString());
            $this->assertCount(1, $data['rows']);
            $row = $data['rows']->first();
            $this->assertSame($habit->id, $row['habit']->id);
            $this->assertTrue($row['weekly']);
            $this->assertCount(1, $row['cells']);
            $this->assertSame('pending', $row['cells'][0]['state']);
            $this->assertTrue($row['cells'][0]['actionable']);
            $this->assertSame($archived->id, $service->build($request, [$this->area->id], 'archived')['rows']->first()['habit']->id);
        } finally {
            $this->travelBack();
        }
    }

    private function badge(string $category, string $key, array $condition, bool $active = true): Badge
    {
        $group = BadgeCategory::firstOrCreate(['key' => $category], ['label' => $category, 'active' => true]);
        return Badge::create(['badge_category_id' => $group->id, 'key' => $key, 'name' => $key, 'description' => $key, 'condition' => $condition, 'active' => $active]);
    }

    public function test_badge_collection_shows_earned_and_next_unearned_threshold_only(): void
    {
        $first = $this->badge('task', 'coverage_first', ['tasks_completed' => 1]);
        $next = $this->badge('task', 'coverage_next', ['tasks_completed' => 3]);
        $later = $this->badge('task', 'coverage_later', ['tasks_completed' => 5]);
        $draft = $this->badge('task', 'coverage_draft', ['tasks_completed' => 2], false);
        $event = $this->badge('general', 'coverage_general', ['event' => 'goal_created']);
        $this->owner->badges()->attach($first->id, ['awarded_at' => now()]);
        $this->task(['completed_at' => now()]);
        $this->goal();
        $data = app(BadgeCollectionService::class)->forUser($this->owner->fresh());
        $this->assertSame(2, $data['earnedCount']);
        $this->assertSame(4, $data['totalCount']);
        $rows = $data['collection']->keyBy(fn($row) => $row['badge']->id);
        $this->assertTrue($rows[$first->id]['earned']);
        $this->assertSame(1, $rows[$first->id]['current']);
        $this->assertSame(1, $rows[$next->id]['current']);
        $this->assertSame(3, $rows[$next->id]['required']);
        $this->assertTrue($rows[$event->id]['earned']);
        $this->assertSame(1, $rows[$event->id]['current']);
        $this->assertFalse($rows->has($later->id));
        $this->assertFalse($rows->has($draft->id));
    }

    public function test_hidden_streak_badges_are_excluded_from_collection_and_inbox(): void
    {
        $badge = $this->badge('streak', 'coverage_streak', ['days' => 3]);
        $this->owner->badges()->attach($badge->id, ['awarded_at' => now()]);
        $center = app(NotificationCenter::class);
        $this->assertTrue($center->publish($this->owner, 'streak_badge', 'coverage-streak', ['badge_id' => $badge->id]));
        $this->preference(['show_streak' => false]);
        $collection = app(BadgeCollectionService::class)->forUser($this->owner);
        $this->assertFalse($collection['collection']->contains(fn($row) => $row['badge']->id === $badge->id));
        $this->assertFalse($center->publish($this->owner, 'streak_badge', 'another-streak'));
        $this->assertSame(0, $center->inbox($this->owner)->where('type', 'streak_badge')->count());
        $this->assertTrue($this->owner->badges()->whereKey($badge->id)->exists());
    }

    public function test_badge_backfill_is_scoped_idempotent_and_does_not_award_xp_or_coins(): void
    {
        $badge = $this->badge('task', 'coverage_backfill', ['tasks_completed' => 1]);
        $other = $this->onboardedUser();
        $this->task(['completed_at' => now()]);
        $this->task(['completed_at' => now(), 'user_id' => $other->id]);
        $before = $this->owner->gameDetails()->firstOrFail()->only(['xp', 'coins']);
        $this->artisan('aurora:badges:backfill', ['--user' => 'invalid'])->assertExitCode(1);
        $this->artisan('aurora:badges:backfill', ['--user' => (string) $this->owner->id])->assertExitCode(0);
        $this->artisan('aurora:badges:backfill', ['--user' => (string) $this->owner->id])->assertExitCode(0);
        $this->assertSame(1, $this->owner->badges()->whereKey($badge->id)->count());
        $this->assertFalse($other->badges()->whereKey($badge->id)->exists());
        $this->assertSame($before, $this->owner->gameDetails()->firstOrFail()->only(['xp', 'coins']));
        $this->artisan('aurora:badges:backfill')->assertExitCode(0);
        $this->assertTrue($other->badges()->whereKey($badge->id)->exists());
    }

    public function test_notification_refresh_command_creates_reminders_for_each_user(): void
    {
        $other = $this->onboardedUser();
        $date = now(config('app.timezone'))->toDateString();
        $this->task(['scheduled_on' => $date]);
        $this->task(['scheduled_on' => $date, 'user_id' => $other->id]);
        $this->artisan('aurora:notifications:refresh')->assertExitCode(0);
        $this->artisan('aurora:notifications:refresh')->assertExitCode(0);
        $this->assertSame(1, $this->owner->notifications()->where('type', 'task_today')->count());
        $this->assertSame(1, $other->notifications()->where('type', 'task_today')->count());
    }

    public function test_focus_history_csv_excludes_foreign_break_and_old_sessions_and_escapes_formula(): void
    {
        $this->travelTo(now()->setDate(2026, 11, 25)->setTime(12, 0));
        try {
            $base = ['user_id' => $this->owner->id, 'category_id' => $this->area->id, 'mode' => 'work', 'status' => 'completed', 'active_slot' => null, 'planned_seconds' => 60, 'elapsed_seconds' => 60, 'started_epoch' => now()->timestamp - 60, 'finished_epoch' => now()->timestamp, 'revision' => 1];
            FocusSession::create($base + ['task_title' => '=1+1']);
            FocusSession::create(array_replace($base, ['user_id' => $this->onboardedUser()->id, 'task_title' => 'Foreign']));
            FocusSession::create(array_replace($base, ['mode' => 'short', 'task_title' => 'Break']));
            FocusSession::create(array_replace($base, ['started_epoch' => now()->subDays(8)->timestamp - 60, 'finished_epoch' => now()->subDays(8)->timestamp, 'task_title' => 'Old']));
            $history = app(FocusHistoryService::class)->pageData($this->owner, 'lt', 7, $this->area->id, []);
            $this->assertCount(7, $history['chart']);
            $this->assertSame(60, array_sum(array_column($history['chart'], 'seconds')));
            $this->assertSame(1, $history['history']->total());
            $response = $this->get('/lt/focus/export?days=7&category=' . $this->area->id)->assertOk()->assertDownload('focus-sessions.csv');
            $csv = $response->streamedContent();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
            $this->assertStringContainsString("'=1+1", $csv);
            foreach (['Foreign', 'Break', 'Old'] as $name)
                $this->assertStringNotContainsString($name, $csv);
        } finally {
            $this->travelBack();
        }
    }

    public function test_avatar_replacement_and_removal_and_cover_replacement_clean_old_files(): void
    {
        // Fake disk ensures nothing in the development public storage is changed.
        Storage::fake('public');
        Storage::fake('profile-media');
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=', true);
        $service = app(ProfileService::class);
        $service->updateAvatar($this->owner, UploadedFile::fake()->createWithContent('avatar.png', $png), false);
        $first = $this->owner->fresh()->details->avatar;
        Storage::disk('profile-media')->assertExists($first);
        $service->updateAvatar($this->owner->fresh(), UploadedFile::fake()->createWithContent('avatar.png', $png), false);
        $second = $this->owner->fresh()->details->avatar;
        $this->assertNotSame($first, $second);
        Storage::disk('profile-media')->assertMissing($first);
        Storage::disk('profile-media')->assertExists($second);
        $service->updateAvatar($this->owner->fresh(), null, true);
        $this->assertNull($this->owner->fresh()->details->avatar);
        Storage::disk('profile-media')->assertMissing($second);
        $service->updateCover($this->owner->fresh(), UploadedFile::fake()->createWithContent('cover.png', $png));
        $old = $this->owner->fresh()->details->cover;
        Storage::disk('profile-media')->assertExists($old);
        $service->updateCover($this->owner->fresh(), UploadedFile::fake()->createWithContent('cover.png', $png));
        $new = $this->owner->fresh()->details->cover;
        $this->assertNotSame($old, $new);
        Storage::disk('profile-media')->assertMissing($old);
        Storage::disk('profile-media')->assertExists($new);
    }

    #[DataProvider('passwordBoundaries')]
    public function test_password_rules_handle_unicode_byte_length_and_required_characters(string $password, bool $valid): void
    {
        $validator = Validator::make(['password' => $password], ['password' => ['required', 'string', new PasswordBytes(), new PasswordRequirements()]]);
        $this->assertSame($valid, $validator->passes());
    }
    public static function passwordBoundaries(): array
    {
        return ['valid' => ['Aurora!123', true], 'unicode' => ['Ąžuolas!1', true], 'no number' => ['Aurora!xx', false], 'no letter' => ['1234567!', false], 'no symbol' => ['Aurora12', false], 'too short' => ['Ab1!', false], '72 bytes' => [str_repeat('a', 70) . '1!', true], '73 bytes' => [str_repeat('a', 71) . '1!', false], 'unicode bytes' => [str_repeat('ą', 36) . '1!', false], 'nul' => ["Aurora!12\0", false]];
    }
}
