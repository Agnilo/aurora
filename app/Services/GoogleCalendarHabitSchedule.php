<?php

namespace App\Services;

use App\Models\{Habit, User};
use Carbon\CarbonImmutable;

final class GoogleCalendarHabitSchedule
{
    public const DAYS_AHEAD = 30;

    /** @return array<string, array{summary: string, start: array{date: string}, end: array{date: string}}> */
    public function activities(User $user): array
    {
        $today = CarbonImmutable::today('Europe/Vilnius');
        $from = $today->startOfWeek(1);
        $to = $today->addDays(self::DAYS_AHEAD);
        $events = [];
        $habits = Habit::query()->where('user_id', $user->id)->whereNull('archived_at')
            ->whereDate('starts_on', '<=', $to->toDateString())
            ->where(fn($query) => $query->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from->toDateString()));
        foreach ($habits->cursor() as $habit) {
            $events += $this->occurrences($habit, $from, $to);
        }
        return $events;
    }

    /**
     * Dates are calendar dates, not instants. Weekly keys use Monday even if
     * the habit starts later in the week; the visible event is the first eligible day.
     * @return array<string, array{summary: string, start: array{date: string}, end: array{date: string}}> 
     */
    public function occurrences(Habit $habit, CarbonImmutable $from, CarbonImmutable $to): array
    {
        if (
            $habit->archived_at !== null || trim($habit->title) === ''
            || !in_array($habit->frequency, ['daily', 'weekly'], true)
        ) {
            return [];
        }
        $first = $habit->starts_on->toDateString();
        $last = $habit->ends_on?->toDateString();
        $weekly = $habit->frequency === 'weekly';
        $events = [];
        for ($day = $from->startOfDay(); $day->lte($to); $day = $day->addDay()) {
            $date = $day->toDateString();
            if ($date < $first || ($last !== null && $date > $last)) {
                continue;
            }
            if (!$weekly && !in_array($day->dayOfWeekIso, $habit->weekdays ?? [], true)) {
                continue;
            }
            $period = $weekly ? $day->startOfWeek(1)->toDateString() : $date;
            $key = 'habit:' . $habit->id . ':' . ($weekly ? 'w:' : 'd:') . $period;
            if (isset($events[$key])) {
                continue;
            }
            $events[$key] = [
                'summary' => $habit->title,
                'start' => ['date' => $date],
                'end' => ['date' => $day->addDay()->toDateString()],
            ];
        }
        return $events;
    }
}
