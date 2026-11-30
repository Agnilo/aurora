<?php

namespace App\Http\Controllers;

use App\Models\Task;
use App\Services\FocusTimerService;
use App\Services\Preferences\CategoryVisibilityService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FocusController extends Controller
{
    public function index(Request $request, string $locale, FocusTimerService $timer, CategoryVisibilityService $visibility)
    {
        $data = $this->filters($request, $visibility);
        $user = $request->user();
        $state = $timer->state($user);
        $categories = $visibility->categories($user);
        $tasks = Task::ownedBy($user)->whereIn('category_id', $categories->pluck('id'))->whereNull('archived_at')->whereNull('completed_at')->orderBy('title')->get(['id', 'title', 'category_id']);
        $days = $data['days'] ?? 14;
        $category = isset($data['category']) ? (int) $data['category'] : null;
        $query = $timer->history($user, $days, $category);
        $today = CarbonImmutable::today(FocusTimerService::ZONE);
        $chart = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = $today->subDays($i);
            $seconds = (clone $query)->whereBetween('finished_epoch', [$date->timestamp, $date->addDay()->timestamp - 1])->sum('elapsed_seconds');
            $chart[] = ['label' => $date->locale($locale)->isoFormat('D MMM'), 'seconds' => (int) $seconds];
        }
        $history = $query->with('category')->orderByDesc('finished_epoch')->orderByDesc('id')->paginate(20)->appends($request->only(['days', 'category']))->fragment('focus-sessions');
        return response()->view('focus.index', compact('state', 'categories', 'tasks', 'days', 'category', 'chart', 'history'))->header('Cache-Control', 'private, no-store');
    }

    public function action(Request $request, string $locale, FocusTimerService $timer)
    {
        $data = $request->validate([
            'action' => ['required', Rule::in(['sync', 'start', 'pause', 'resume', 'stop', 'settings'])],
            'mode' => ['required_if:action,start', Rule::in(FocusTimerService::MODES)],
            'id' => ['required_if:action,pause,resume,stop', 'integer', 'min:1'],
            'revision' => ['required_if:action,pause,resume,stop', 'integer', 'min:0'],
            'task_id' => ['nullable', 'integer', 'min:1'],
            'category_id' => ['nullable', 'integer', 'min:1'],
            'settings' => ['required_if:action,settings', 'array:work_minutes,short_minutes,long_minutes'],
            'settings.work_minutes' => ['required_if:action,settings', 'integer', 'between:1,180'],
            'settings.short_minutes' => ['required_if:action,settings', 'integer', 'between:1,60'],
            'settings.long_minutes' => ['required_if:action,settings', 'integer', 'between:1,120'],
        ]);
        $state = $timer->state($request->user(), $data);
        return response()->json($state)->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, string $locale, FocusTimerService $timer, CategoryVisibilityService $visibility)
    {
        $data = $this->filters($request, $visibility);
        $timer->state($request->user());
        $query = $timer->history($request->user(), $data['days'] ?? 14, isset($data['category']) ? (int) $data['category'] : null);
        return response()->streamDownload(function () use ($query) {
            $file = fopen('php://output', 'w');
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, [t('focus.date'), t('focus.task'), t('focus.category'), t('focus.seconds'), t('focus.status')], ',', '"', '');
            $safe = static fn($value) => preg_match('/^[\s\x00-\x1f]*[=+@-]|^[\t\r\n]/u', (string) $value) ? "'" . $value : $value;
            foreach ($query->with('category')->lazyById(200) as $session) {
                fputcsv($file, [CarbonImmutable::createFromTimestamp($session->finished_epoch, FocusTimerService::ZONE)->format('Y-m-d H:i:s'), $safe($session->task_title ?? t('focus.free')), $safe($session->category?->translated_name ?? ''), $session->elapsed_seconds, t('focus.' . $session->status)], ',', '"', '');
            }
            fclose($file);
        }, 'focus-sessions.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    private function filters(Request $request, CategoryVisibilityService $visibility): array
    {
        $data = $request->validate(['tab' => ['sometimes', Rule::in(['timer', 'sessions'])], 'days' => ['sometimes', 'integer', Rule::in([7, 14, 28])], 'category' => ['nullable', 'integer'], 'page' => ['sometimes', 'integer', 'min:1']]);
        if (isset($data['category']) && !in_array((int) $data['category'], $visibility->ids($request->user()), true)) {
            throw ValidationException::withMessages(['category' => t('focus.invalid_category')]);
        }
        return $data;
    }
}
