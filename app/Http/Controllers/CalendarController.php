<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\PlanningCalendarService;
use App\Services\Preferences\CategoryVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class CalendarController extends Controller
{
    public function index(Request $request, string $locale): \Illuminate\Http\Response
    {
        $categories = app(CategoryVisibilityService::class)->categories(AuthenticatedUser::get($request));
        /** @var array{date?: string, view?: string, type?: string, status?: string, category?: int|string|bool|float|null} $data Validated by the rules below. */
        $data = $request->validate([
            'date' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:2100-12-31'],
            'view' => ['sometimes', 'required', Rule::in(['month', 'week', 'day'])],
            'type' => ['sometimes', 'required', Rule::in(['all', 'task', 'habit', 'goal', 'milestone'])],
            'category' => ['nullable', 'integer', Rule::in($categories->pluck('id')->all())],
            'status' => ['sometimes', 'required', Rule::in(['all', 'open', 'done'])],
        ], [
            'date.*' => t('calendar.invalid_date'),
            'view.*' => t('calendar.invalid_filter'),
            'type.*' => t('calendar.invalid_filter'),
            'category.*' => t('calendar.invalid_filter'),
            'status.*' => t('calendar.invalid_filter'),
        ]);
        $data['category'] = isset($data['category']) ? (int) $data['category'] : null;
        $calendar = app(PlanningCalendarService::class)->build(AuthenticatedUser::get($request), $categories, $data, $locale);
        $fragment = $request->header('X-Aurora-Planning-Calendar') === '1';
        return response()->view($fragment ? 'calendar.content' : 'calendar.index', compact('calendar', 'categories'))
            ->header('Cache-Control', 'private, no-store');
    }
}
