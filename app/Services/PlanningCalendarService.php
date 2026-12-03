<?php

namespace App\Services;

use App\Models\{Goal, Habit, Milestone, Task, User};
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;

class PlanningCalendarService
{
    public const MIN_DATE = '1900-01-01';
    public const MAX_DATE = '2100-12-31';

    /**
     * @return array{CarbonImmutable, CarbonImmutable}
     */
    public function range(CarbonImmutable $date, string $view): array
    {
        return match ($view) {
            'day' => [$date, $date],
            'week' => [$date->startOfWeek(1), $date->startOfWeek(1)->addDays(6)],
            default => [$date->startOfMonth()->startOfWeek(1), $date->endOfMonth()->startOfWeek(1)->addDays(6)],
        };
    }

    /**
     * @param Collection<array-key, \App\Models\Category> $categories
     * @param array{date?: string, view?: string, type?: string, status?: string, category?: int|string|null} $filters
     * @return array{days: array<string, array{date: CarbonImmutable, events: list<array{id: int, type: string, title: string|null, category: string|null, color: string, state: string, url: string, detail: string|null, weekly: bool}>}>, view: string, type: string, category: int|null, status: string, label: string, unscheduled: Collection<int, array{id: int, type: string, title: string|null, category: string|null, color: string, state: string, url: string, detail: string|null, weekly: bool}>, unscheduledCount: int, selected: string, today: string, month: string, previous: string|null, next: string|null}
     */
    public function build(User $user, Collection $categories, array $filters, string $locale): array
    {
        $today = CarbonImmutable::today('Europe/Vilnius');
        $selected = CarbonImmutable::parse($filters['date'] ?? $today->toDateString(), 'Europe/Vilnius')->startOfDay();
        $view = $filters['view'] ?? 'month';
        $type = $filters['type'] ?? 'all';
        $status = $filters['status'] ?? 'all';
        $category = isset($filters['category']) ? (int) $filters['category'] : null;
        $ids = $category === null ? $categories->pluck('id')->all() : [$category];
        [$start, $end] = $this->range($selected, $view);
        $from = $start->toDateString();
        $to = $end->toDateString();
        $days = [];
        for ($day = $start; $day->lte($end); $day = $day->addDay()) {
            $days[$day->toDateString()] = ['date' => $day, 'events' => []];
        }
        $add = function (string $date, array $event) use (&$days, $status) {
            // All callers construct events through event().
            /** @var array{id: int, type: string, title: string|null, category: string|null, color: string, state: string, url: string, detail: string|null, weekly: bool} $calendarEvent */
            $calendarEvent = $event;
            if (isset($days[$date]) && ($status === 'all' || ($status === 'done') === ($calendarEvent['state'] === 'done'))) {
                $days[$date]['events'][] = $calendarEvent;
            }
        };
        /** @var Collection<int, array{id: int, type: string, title: string|null, category: string|null, color: string, state: string, url: string, detail: string|null, weekly: bool}> $unscheduled */
        $unscheduled = collect();
        $unscheduledCount = 0;
        if (in_array($type, ['all', 'task'], true)) {
            $tasks = Task::ownedBy($user)->whereIn('category_id', $ids)->whereNull('archived_at')->with('category');
            foreach ((clone $tasks)->whereDate('scheduled_on', '>=', $from)->whereDate('scheduled_on', '<=', $to)->get() as $task) {
                $date = $task->scheduled_on?->toDateString();
                if ($date === null) {
                    continue;
                }
                $state = $task->completed_at ? 'done' : ((int) $task->quantity_progress > 0 ? 'partial' : $this->state($date, $today->toDateString()));
                $add($date, $this->event('task', $task, $task->category, $state, route('tasks.edit', ['locale' => $locale, 'task' => $task]), $this->quantity($task->quantity_target, $task->quantity_progress, $task->quantity_unit)));
            }
            if ($status !== 'done') {
                $query = (clone $tasks)->whereNull('scheduled_on')->whereNull('completed_at');
                $unscheduledCount = (clone $query)->count();
                $unscheduled = $query->orderByDesc('id')->limit(10)->get()->map(fn($task) => $this->event('task', $task, $task->category, (int) $task->quantity_progress > 0 ? 'partial' : 'pending', route('tasks.edit', ['locale' => $locale, 'task' => $task]), $this->quantity($task->quantity_target, $task->quantity_progress, $task->quantity_unit)));
            }
        }
        if (in_array($type, ['all', 'goal'], true)) {
            $goals = Goal::where('user_id', $user->id)->whereIn('category_id', $ids)->with('category')
                ->where(fn($q) => $q->where(fn($q) => $q->whereDate('deadline', '>=', $from)->whereDate('deadline', '<=', $to))
                    ->orWhere(fn($q) => $q->whereNull('deadline')->whereDate('end_date', '>=', $from)->whereDate('end_date', '<=', $to)))->get();
            foreach ($goals as $goal) {
                $date = ($goal->deadline ?? $goal->end_date)?->toDateString();
                if ($date === null) {
                    continue;
                }
                $add($date, $this->event('goal', $goal, $goal->category, $goal->is_completed ? 'done' : $this->state($date, $today->toDateString()), route('goals.show', ['locale' => $locale, 'goal' => $goal])));
            }
        }
        if (in_array($type, ['all', 'milestone'], true)) {
            $milestones = Milestone::whereHas('goal', fn($q) => $q->where('user_id', $user->id)->whereIn('category_id', $ids))
                ->whereDate('deadline', '>=', $from)->whereDate('deadline', '<=', $to)->with('goal.category')->get();
            foreach ($milestones as $milestone) {
                $date = $milestone->deadline?->toDateString();
                $goal = $milestone->goal;
                if ($date === null || $goal === null) {
                    continue;
                }
                $add($date, $this->event('milestone', $milestone, $goal->category, $milestone->is_completed ? 'done' : $this->state($date, $today->toDateString()), route('goals.show', ['locale' => $locale, 'goal' => $goal]), $goal->title));
            }
        }
        if (in_array($type, ['all', 'habit'], true)) {
            $weekStart = $start->startOfWeek(1);
            $weekEnd = $end->startOfWeek(1)->addDays(6);
            $first = $weekStart->toDateString();
            $last = $weekEnd->toDateString();
            $period = fn(\Illuminate\Database\Eloquent\Builder|\Illuminate\Database\Eloquent\Relations\Relation $q) => $q->whereDate('period_start', '>=', $first)->whereDate('period_start', '<=', $last);
            $habits = Habit::where('user_id', $user->id)->whereIn('category_id', $ids)->whereNull('archived_at')
                ->where(fn($q) => $q->where(fn($q) => $q->whereDate('starts_on', '<=', $last)->where(fn($q) => $q->whereNull('ends_on')->orWhereDate('ends_on', '>=', $first)))->orWhereHas('completions', $period))
                ->with(['category', 'completions' => $period])->get();
            $habitCalendar = app(HabitCalendarService::class);
            foreach ($habits as $habit) {
                for ($week = $weekStart; $week->lte($weekEnd); $week = $week->addWeek()) {
                    $weekDays = array_map(fn($offset) => $week->addDays($offset), range(0, 6));
                    $row = $habitCalendar->row($habit, $weekDays);
                    $url = route('habits.edit', ['locale' => $locale, 'habit' => $habit]);
                    if ($row['weekly']) {
                        $eligible = array_values(array_filter($weekDays, fn($d) => $d->toDateString() >= $habit->starts_on->toDateString() && (!$habit->ends_on || $d->toDateString() <= $habit->ends_on->toDateString())));
                        $cell = $row['cells'][0];
                        if ($cell['state'] === 'unscheduled')
                            continue;
                        $anchor = $eligible[0] ?? $week;
                        if ($view === 'day') {
                            if (!in_array($selected->toDateString(), array_map(fn($d) => $d->toDateString(), $eligible), true))
                                continue;
                            $anchor = $selected;
                        }
                        $add($anchor->toDateString(), $this->event('habit', $habit, $habit->category, $cell['state'], $url, $this->habitQuantity($cell, $habit), true));
                    } else {
                        foreach ($weekDays as $i => $day) {
                            $cell = $row['cells'][$i];
                            if ($cell['state'] !== 'unscheduled')
                                $add($day->toDateString(), $this->event('habit', $habit, $habit->category, $cell['state'], $url, $this->habitQuantity($cell, $habit)));
                        }
                    }
                }
            }
        }
        foreach ($days as &$day) {
            usort($day['events'], fn($a, $b) => [$a['state'] === 'done', array_search($a['type'], ['goal', 'milestone', 'task', 'habit'], true), mb_strtolower($a['title'] ?? ''), $a['id']] <=> [$b['state'] === 'done', array_search($b['type'], ['goal', 'milestone', 'task', 'habit'], true), mb_strtolower($b['title'] ?? ''), $b['id']]);
        }
        unset($day);
        $previous = match ($view) { 'day' => $selected->subDay(), 'week' => $selected->subWeek(), default => $selected->subMonthNoOverflow()};
        $next = match ($view) { 'day' => $selected->addDay(), 'week' => $selected->addWeek(), default => $selected->addMonthNoOverflow()};
        $selected->locale($locale);
        $start->locale($locale);
        $end->locale($locale);
        $label = match ($view) {
            'day' => $selected->isoFormat('LL'),
            'week' => $start->isoFormat('D MMM YYYY') . ' – ' . $end->isoFormat('D MMM YYYY'),
            default => $selected->isoFormat('MMMM YYYY'),
        };
        return compact('days', 'view', 'type', 'category', 'status', 'label', 'unscheduled', 'unscheduledCount') + [
            'selected' => $selected->toDateString(),
            'today' => $today->toDateString(),
            'month' => $selected->format('Y-m'),
            'previous' => $previous->toDateString() >= self::MIN_DATE ? $previous->toDateString() : null,
            'next' => $next->toDateString() <= self::MAX_DATE ? $next->toDateString() : null,
        ];
    }

    private function state(string $date, string $today): string
    {
        return $date < $today ? 'overdue' : ($date === $today ? 'pending' : 'future');
    }

    /**
     * @param int|null $target
     * @param int|null $progress
     * @param string|null $unit
     */
    private function quantity($target, $progress, $unit): ?string
    {
        return (int) $target > 0 ? trim((int) $progress . '/' . (int) $target . ' ' . $unit) : null;
    }

    /**
     * @param array{state: string, quantity: string|null, target: int, progress: int, actionable: bool} $cell
     */
    private function habitQuantity(array $cell, Habit $habit): ?string
    {
        return $cell['quantity'] !== null ? trim($cell['quantity'] . ' ' . $habit->quantity_unit) : null;
    }

    /**
     * @param Goal|Habit|Milestone|Task $record
     * @param \App\Models\Category|null $category
     * @return array{id: int, type: string, title: string|null, category: string|null, color: string, state: string, url: string, detail: string|null, weekly: bool}
     */
    private function event(string $type, $record, $category, string $state, string $url, ?string $detail = null, bool $weekly = false): array
    {
        $color = $category->color ?? '';
        return [
            'id' => $record->id,
            'type' => $type,
            'title' => $record->title,
            'category' => $category?->translated_name,
            'color' => preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#bc8392',
            'state' => $state,
            'url' => $url,
            'detail' => $detail,
            'weekly' => $weekly
        ];
    }
}
