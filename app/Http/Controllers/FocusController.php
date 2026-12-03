<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\FocusHistoryService;
use App\Services\FocusTimerService;
use App\Services\Preferences\CategoryVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class FocusController extends Controller
{
    public function index(Request $request, string $locale, FocusHistoryService $history, CategoryVisibilityService $visibility): \Illuminate\Http\Response
    {
        $data = $this->filters($request, $visibility);
        return response()->view('focus.index', $history->pageData(
            AuthenticatedUser::get($request),
            $locale,
            (int) ($data['days'] ?? 14),
            isset($data['category']) ? (int) $data['category'] : null,
            array_intersect_key($data, ['days' => true, 'category' => true])
        ))->header('Cache-Control', 'private, no-store');
    }

    public function action(Request $request, string $locale, FocusTimerService $timer): \Illuminate\Http\JsonResponse
    {
        /** @var array{action: string, mode?: string, id?: int|string|bool|float, revision?: int|string|bool|float, task_id?: int|string|bool|float|null, category_id?: int|string|bool|float|null, settings?: array<string, mixed>} $data Validated by the rules below. */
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
        $state = $timer->state(AuthenticatedUser::get($request), $data);
        return response()->json($state)->header('Cache-Control', 'private, no-store');
    }

    public function export(Request $request, string $locale, FocusHistoryService $history, CategoryVisibilityService $visibility): \Symfony\Component\HttpFoundation\StreamedResponse
    {
        $data = $this->filters($request, $visibility);
        $writer = $history->csvWriter(AuthenticatedUser::get($request), (int) ($data['days'] ?? 14), isset($data['category']) ? (int) $data['category'] : null);
        return response()->streamDownload($writer, 'focus-sessions.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
    }

    /**
     * @return array{tab?: string, days?: int|string|bool|float, category?: int|string|bool|float|null, page?: int|string|bool|float}
     */
    private function filters(Request $request, CategoryVisibilityService $visibility): array
    {
        /** @var array{tab?: string, days?: int|string|bool|float, category?: int|string|bool|float|null, page?: int|string|bool|float} $data Validated by the rules below. */
        $data = $request->validate(['tab' => ['sometimes', Rule::in(['timer', 'sessions'])], 'days' => ['sometimes', 'integer', Rule::in([7, 14, 28])], 'category' => ['nullable', 'integer'], 'page' => ['sometimes', 'integer', 'min:1']]);
        if (isset($data['category']) && !in_array((int) $data['category'], $visibility->ids(AuthenticatedUser::get($request)), true)) {
            throw ValidationException::withMessages(['category' => t('focus.invalid_category')]);
        }
        return $data;
    }
}
