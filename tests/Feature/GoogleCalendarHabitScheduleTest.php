<?php

namespace Tests\Feature;

use App\Models\Habit;
use App\Services\GoogleCalendarHabitSchedule;
use App\Services\GoogleCalendarSyncService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GoogleCalendarHabitScheduleTest extends TestCase
{
    private function habit(array $attributes = []): Habit
    {
        $habit = new Habit(array_replace([
            'title' => 'Habit',
            'frequency' => 'daily',
            'weekdays' => [1, 3, 5],
            'starts_on' => '2026-12-09',
            'ends_on' => '2026-12-18',
        ], $attributes));
        $habit->id = 7;
        return $habit;
    }

    private function occurrences(Habit $habit): array
    {
        return app(GoogleCalendarHabitSchedule::class)->occurrences(
            $habit,
            CarbonImmutable::parse('2026-12-07'),
            CarbonImmutable::parse('2026-12-20')
        );
    }

    public function test_daily_occurrences_respect_weekdays_and_date_bounds(): void
    {
        $events = $this->occurrences($this->habit());
        $this->assertSame([
            'habit:7:d:2026-12-09',
            'habit:7:d:2026-12-11',
            'habit:7:d:2026-12-14',
            'habit:7:d:2026-12-16',
            'habit:7:d:2026-12-18'
        ], array_keys($events));
        $this->assertSame('2026-12-19', $events['habit:7:d:2026-12-18']['end']['date']);
    }

    public function test_weekly_occurrences_have_stable_monday_keys_and_first_eligible_dates(): void
    {
        $events = $this->occurrences($this->habit(['frequency' => 'weekly']));
        $this->assertSame(['habit:7:w:2026-12-07', 'habit:7:w:2026-12-14'], array_keys($events));
        $this->assertSame('2026-12-09', $events['habit:7:w:2026-12-07']['start']['date']);
        $this->assertSame('2026-12-14', $events['habit:7:w:2026-12-14']['start']['date']);
    }

    public function test_archived_habits_are_excluded(): void
    {
        $this->assertSame([], $this->occurrences($this->habit(['archived_at' => '2026-12-10 12:00:00'])));
    }

    public function test_reconcile_removes_obsolete_managed_habit_but_not_personal_event(): void
    {
        config(['app.key' => 'test-only-key', 'google-calendar.client_id' => 'client', 'google-calendar.client_secret' => 'secret']);
        $url = 'https://www.googleapis.com/calendar/v3/calendars/test-calendar/events';
        $owner = hash_hmac('sha256', 'aurora-calendar-v1|1|test-calendar', 'test-only-key');
        Http::preventStrayRequests();
        Http::fake(function (Request $request) use ($owner) {
            if ($request->url() === 'https://oauth2.googleapis.com/token') {
                return Http::response(['access_token' => 'access']);
            }
            if ($request->method() === 'GET') {
                return Http::response([
                    'items' => [
                        ['id' => 'old-habit', 'extendedProperties' => ['private' => ['auroraOwner' => $owner, 'auroraKey' => 'habit:7:d:2026-12-09']]],
                        ['id' => 'personal', 'extendedProperties' => ['private' => ['auroraOwner' => 'other', 'auroraKey' => 'habit:7:d:2026-12-09']]],
                    ]
                ]);
            }
            return Http::response([], 204);
        });
        $result = app(GoogleCalendarSyncService::class)->reconcile('1', 'test-calendar', 'refresh', []);
        $this->assertSame(1, $result['deleted']);
        Http::assertSent(fn(Request $r) => $r->method() === 'DELETE' && $r->url() === $url . '/old-habit');
        Http::assertNotSent(fn(Request $r) => str_ends_with($r->url(), '/personal'));
    }
}
