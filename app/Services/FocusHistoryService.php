<?php

namespace App\Services;

use App\Models\Task;
use App\Models\User;
use App\Services\Preferences\CategoryVisibilityService;
use Carbon\CarbonImmutable;

class FocusHistoryService
{
    public function __construct(
        private readonly FocusTimerService $timer,
        private readonly CategoryVisibilityService $visibility,
    ) {
    }

    /**
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function pageData(User $user, string $locale, int|string $days, ?int $category, array $filters): array
    {
        $days = (int) $days;
        $state = $this->timer->state($user);
        $categories = $this->visibility->categories($user);
        $tasks = Task::ownedBy($user)->whereIn('category_id', $categories->pluck('id'))
            ->whereNull('archived_at')->whereNull('completed_at')->orderBy('title')->get(['id', 'title', 'category_id']);
        $query = $this->timer->history($user, $days, $category);
        $today = CarbonImmutable::today(FocusTimerService::ZONE);
        $chart = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $today->subDays($i);
            $seconds = (clone $query)->whereBetween('finished_epoch', [$date->timestamp, $date->addDay()->getTimestamp() - 1])->sum('elapsed_seconds');
            $date->locale($locale);
            $chart[] = ['label' => $date->isoFormat('D MMM'), 'seconds' => (int) $seconds];
        }
        $history = $query->with('category')->orderByDesc('finished_epoch')->orderByDesc('id')
            ->paginate(20)->appends($filters)->fragment('focus-sessions');
        return compact('state', 'categories', 'tasks', 'days', 'category', 'chart', 'history');
    }

    public function csvWriter(User $user, int $days, ?int $category): \Closure
    {
        $this->timer->state($user);
        $query = $this->timer->history($user, $days, $category);
        return function () use ($query): void {
            $file = fopen('php://output', 'w');
            if ($file === false) {
                throw new \RuntimeException('Unable to open CSV output stream.');
            }
            try {
                fwrite($file, "\xEF\xBB\xBF");
                fputcsv($file, [t('focus.date'), t('focus.task'), t('focus.category'), t('focus.seconds'), t('focus.status')], ',', '"', '');
                $safe = static fn(string $value): string => preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/u', $value) ? "'" . $value : $value;
                foreach ($query->with('category')->lazyById(200) as $session) {
                    $finishedEpoch = $session->finished_epoch;
                    if ($finishedEpoch === null) {
                        continue;
                    }
                    fputcsv($file, [
                        CarbonImmutable::createFromTimestamp($finishedEpoch, FocusTimerService::ZONE)->format('Y-m-d H:i:s'),
                        $safe($session->task_title ?? t('focus.free')),
                        $safe($session->category->translated_name ?? ''),
                        $session->elapsed_seconds,
                        t('focus.' . $session->status),
                    ], ',', '"', '');
                }
            } finally {
                fclose($file);
            }
        };
    }
}
