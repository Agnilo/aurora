<?php

namespace App\Services;

use App\Support\AuthenticatedUser;

use App\Models\{Habit, HabitCompletion};
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;

class HabitCalendarService
{
    public const MIN_DATE = '1900-01-01';
    public const MAX_DATE = '2100-12-31';

    /**
     * @param list<int> $visibleCategoryIds
     * @return array{start: CarbonImmutable, end: CarbonImmutable, days: list<CarbonImmutable>, today: string, selected: string, rows: \Illuminate\Support\Collection<int, array{habit: Habit, weekly: bool, cells: list<array{state: string, quantity: string|null, target: int, progress: int, actionable: bool}>}>, page: int, lastPage: int, previous: string|null, next: string|null}
     */
    public function build(Request $request, $visibleCategoryIds, string $status): array
    {
        $today = CarbonImmutable::today('Europe/Vilnius');
        $selected = CarbonImmutable::parse($request->query('week', $today->toDateString()), 'UTC')->startOfDay();
        $start = $selected->startOfWeek(1);
        $end = $start->addDays(6);
        $from = $start->toDateString();
        $to = $end->toDateString();
        $days = array_map(fn($offset) => $start->addDays($offset), range(0, 6));

        $periodFilter = fn(\Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Relations\Relation $query) => $query->whereBetween('period_start', [$from, $to]);
        $habits = Habit::query()
            ->where('user_id', AuthenticatedUser::get($request)->id)
            ->whereIn('category_id', $visibleCategoryIds)
            ->with(['category', 'completions' => $periodFilter])
            ->where(function ($query) use ($from, $to, $periodFilter) {
                $query->where(function ($scheduled) use ($from, $to) {
                    $scheduled->whereDate('starts_on', '<=', $to)
                        ->where(function ($ending) use ($from) {
                            $ending->whereNull('ends_on')->orWhereDate('ends_on', '>=', $from);
                        });
                })->orWhereHas('completions', $periodFilter);
            });

        if ($status === 'archived') {
            $habits->whereNotNull('archived_at');
        } else {
            $habits->whereNull('archived_at');
        }

        $items = $habits->orderByDesc('created_at')->orderByDesc('id')->paginate(15, ['*'], 'calendar_page');
        if ($items->currentPage() > $items->lastPage()) {
            $items = $habits->paginate(15, ['*'], 'calendar_page', $items->lastPage());
        }

        $rows = $items->getCollection()->map(fn(Habit $habit) => $this->row($habit, $days));

        return [
            'start' => $start,
            'end' => $end,
            'days' => $days,
            'today' => $today->toDateString(),
            'selected' => $selected->toDateString(),
            'rows' => $rows,
            'page' => $items->currentPage(),
            'lastPage' => $items->lastPage(),
            'previous' => $start->subWeek()->toDateString() >= self::MIN_DATE ? $start->subWeek()->toDateString() : null,
            'next' => $start->addWeek()->toDateString() <= self::MAX_DATE ? $start->addWeek()->toDateString() : null,
        ];
    }

    /**
     * @param list<CarbonImmutable> $days
     * @return array{habit: Habit, weekly: bool, cells: list<array{state: string, quantity: string|null, target: int, progress: int, actionable: bool}>}
     */
    public function row(Habit $habit, array $days): array
    {
        $today = $habit->today()->toDateString();
        $period = $habit->period();
        $dueToday = $habit->dueToday();
        $first = $habit->starts_on->toDateString();
        $last = $habit->ends_on?->toDateString();
        $archiveDate = $habit->archived_at?->copy()->setTimezone($habit->timezone)->toDateString();
        $completions = $habit->completions->keyBy(fn(HabitCompletion $entry) => $entry->period_start->toDateString());
        $scheduled = static fn(string $date): bool => $date >= $first
            && ($last === null || $date <= $last)
            && ($archiveDate === null || $date < $archiveDate);

        if ($habit->frequency === 'weekly') {
            $eligible = array_values(array_filter($days, fn($day) => $scheduled($day->toDateString())));
            $week = $days[0]->toDateString();
            $entry = $completions->get($week);
            $firstDay = $eligible ? $eligible[0]->toDateString() : null;
            $lastDay = $eligible ? end($eligible)->toDateString() : null;
            $cells = [$this->cell($habit, $entry, $firstDay, $lastDay, $today, $dueToday && $period === $week)];
        } else {
            $cells = array_map(function ($day) use ($habit, $completions, $scheduled, $today, $period, $dueToday) {
                $date = $day->toDateString();
                $due = $scheduled($date) && in_array($day->dayOfWeekIso, $habit->weekdays ?? [], true);
                return $this->cell($habit, $completions->get($date), $due ? $date : null, $due ? $date : null, $today, $due && $dueToday && $period === $date);
            }, $days);
        }

        return ['habit' => $habit, 'weekly' => $habit->frequency === 'weekly', 'cells' => $cells];
    }

    /**
     * @return array{state: string, quantity: string|null, target: int, progress: int, actionable: bool}
     */
    private function cell(Habit $habit, ?HabitCompletion $entry, ?string $first, ?string $last, string $today, bool $actionable): array
    {
        $target = max(0, (int) $habit->quantity_target);
        $progress = max(0, (int) ($entry->quantity_progress ?? 0));
        $state = match (true) {
            (bool) $entry?->completed_at => 'done',
            $progress > 0 => 'partial',
            $first === null => 'unscheduled',
            $first > $today => 'future',
            $last < $today => 'missed',
            default => 'pending',
        };
        return [
            'state' => $state,
            'quantity' => $target > 0 && !in_array($state, ['unscheduled', 'future'], true)
                ? $progress . '/' . $target : null,
            'target' => $target,
            'progress' => $progress,
            'actionable' => $actionable,
        ];
    }
}
