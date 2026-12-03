<?php

namespace App\Services;

use App\Models\{FocusPreference, FocusSession, Task, User};
use App\Services\Preferences\CategoryVisibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class FocusTimerService
{
    public const MODES = ['work', 'short', 'long'];
    public const ZONE = 'Europe/Vilnius';

    /**
     * @param array{action?: string, mode?: string, id?: int|string|bool|float, revision?: int|string|bool|float, task_id?: int|string|bool|float|null, category_id?: int|string|bool|float|null, settings?: array<string, mixed>} $command
     * @return array{now: int, active: array<string, mixed>|null, settings: array<string, mixed>, round: int, next_mode: string, conflict: bool, finished: array<string, mixed>|null, last_work: array<string, mixed>|null, stats: array{today_seconds: int, today_rounds: int, week_seconds: int}}
     */
    public function state(User $user, array $command = []): array
    {
        return DB::transaction(function () use ($user, $command) {
            User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();
            $now = now()->getTimestamp();
            $prefs = FocusPreference::firstOrCreate(['user_id' => $user->id]);
            $active = FocusSession::where('user_id', $user->id)->where('active_slot', 1)->lockForUpdate()->first();
            $finished = null;
            if ($active && $active->status === 'running' && $active->elapsedAt($now) >= $active->planned_seconds) {
                $end = $active->running_since + $active->planned_seconds - $active->elapsed_seconds;
                $this->finish($active, $prefs, $end, true);
                $finished = $active;
                $active = null;
            }
            $action = $command['action'] ?? 'sync';
            $conflict = false;
            if ($action === 'settings') {
                if ($active)
                    $conflict = true;
                else
                    $prefs->update($command['settings'] ?? throw new \LogicException('Validated focus settings are missing.'));
            } elseif ($action === 'start') {
                if ($active) {
                    $conflict = true;
                } else {
                    $mode = $command['mode'] ?? throw new \LogicException('Validated focus mode is missing.');
                    $task = null;
                    $category = null;
                    $visible = app(CategoryVisibilityService::class)->ids($user);
                    if ($mode === 'work') {
                        if (!empty($command['task_id'])) {
                            $task = Task::ownedBy($user)->whereIn('category_id', $visible)->whereNull('archived_at')->whereNull('completed_at')->find((int) $command['task_id']);
                            if (!$task)
                                throw ValidationException::withMessages(['task_id' => t('focus.invalid_task')]);
                            $category = $task->category_id;
                        } elseif (!empty($command['category_id'])) {
                            $category = (int) $command['category_id'];
                            if (!in_array($category, $visible, true))
                                throw ValidationException::withMessages(['category_id' => t('focus.invalid_category')]);
                        }
                    }
                    $minutes = match ($mode) {
                        'work' => $prefs->work_minutes,
                        'short' => $prefs->short_minutes,
                        'long' => $prefs->long_minutes,
                        default => throw new \LogicException('Invalid focus mode.'),
                    };
                    $active = FocusSession::create([
                        'user_id' => $user->id,
                        'task_id' => $task?->id,
                        'category_id' => $category,
                        'task_title' => $task?->title,
                        'mode' => $mode,
                        'status' => 'running',
                        'active_slot' => 1,
                        'planned_seconds' => $minutes * 60,
                        'elapsed_seconds' => 0,
                        'running_since' => $now,
                        'started_epoch' => $now,
                        'revision' => 0,
                    ]);
                }
            } elseif (in_array($action, ['pause', 'resume', 'stop'], true)) {
                if (!$active || $active->id !== (int) ($command['id'] ?? 0) || $active->revision !== (int) ($command['revision'] ?? -1)) {
                    $conflict = true;
                } elseif ($action === 'pause' && $active->status === 'running') {
                    $active->update(['elapsed_seconds' => $active->elapsedAt($now), 'running_since' => null, 'status' => 'paused', 'revision' => $active->revision + 1]);
                } elseif ($action === 'resume' && $active->status === 'paused') {
                    $active->update(['running_since' => $now, 'status' => 'running', 'revision' => $active->revision + 1]);
                } elseif ($action === 'stop') {
                    $this->finish($active, $prefs, $now, false);
                    $active = null;
                } else
                    $conflict = true;
            }
            $last = FocusSession::where('user_id', $user->id)->where('mode', 'work')->where('status', 'completed')->orderByDesc('finished_epoch')->orderByDesc('id')->first();
            return [
                'now' => $now,
                'active' => $active ? $this->payload($active, $now) : null,
                'settings' => $prefs->only(['work_minutes', 'short_minutes', 'long_minutes']),
                'round' => $prefs->round,
                'next_mode' => $prefs->next_mode,
                'conflict' => $conflict,
                'finished' => $finished ? $this->payload($finished, $now) : null,
                'last_work' => $last ? $this->payload($last, $now) : null,
                'stats' => $this->stats($user),
            ];
        }, 3);
    }

    private function finish(FocusSession $session, FocusPreference $prefs, int $at, bool $complete): void
    {
        $elapsed = $complete ? $session->planned_seconds : $session->elapsedAt($at);
        $session->update([
            'status' => $complete ? 'completed' : 'stopped',
            'active_slot' => null,
            'elapsed_seconds' => $elapsed,
            'running_since' => null,
            'finished_epoch' => $at,
            'revision' => $session->revision + 1
        ]);
        if (!$complete)
            return;
        if ($session->mode === 'work') {
            $round = ($prefs->round % 4) + 1;
            $prefs->update(['round' => $round, 'next_mode' => $round === 4 ? 'long' : 'short']);
        } else {
            $prefs->update(['round' => $session->mode === 'long' ? 0 : $prefs->round, 'next_mode' => 'work']);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(FocusSession $session, int $now): array
    {
        $task = $session->task_id ? Task::where('user_id', $session->user_id)->find($session->task_id) : null;
        return $session->only(['id', 'mode', 'status', 'planned_seconds', 'revision', 'task_title', 'task_id', 'category_id']) + [
            'remaining' => max(0, $session->planned_seconds - $session->elapsedAt($now)),
            'task_url' => $task ? route('tasks.edit', ['locale' => app()->getLocale(), 'task' => $task]) : null,
            'complete_url' => $task && !$task->archived_at && !$task->completed_at && !(int) $task->quantity_target
                ? route('tasks.toggle-complete', ['locale' => app()->getLocale(), 'task' => $task]) : null,
        ];
    }

    /** @return \Illuminate\Database\Eloquent\Builder<FocusSession> */
    public function history(User $user, int $days, ?int $category = null): \Illuminate\Database\Eloquent\Builder
    {
        $today = CarbonImmutable::today(self::ZONE);
        return FocusSession::where('user_id', $user->id)->where('mode', 'work')
            ->whereIn('status', ['completed', 'stopped'])->where('elapsed_seconds', '>', 0)
            ->whereBetween('finished_epoch', [$today->subDays($days - 1)->timestamp, $today->addDay()->getTimestamp() - 1])
            ->when($category !== null, fn($q) => $q->where('category_id', $category));
    }

    /**
     * @return array{today_seconds: int, today_rounds: int, week_seconds: int}
     */
    public function stats(User $user): array
    {
        $today = CarbonImmutable::today(self::ZONE);
        $query = $this->history($user, 7);
        $daily = (clone $query)->where('finished_epoch', '>=', $today->timestamp);
        return [
            'today_seconds' => (int) (clone $daily)->sum('elapsed_seconds'),
            'today_rounds' => (clone $daily)->where('status', 'completed')->count(),
            'week_seconds' => (int) $query->sum('elapsed_seconds')
        ];
    }
}
