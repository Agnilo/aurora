<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\DashboardService;
use App\Services\HabitCalendarService;
use App\Services\Preferences\CategoryVisibilityService;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, StreakVisibilityService $streakVisibility, DashboardService $dashboard): View|Response
    {
        $request->validate([
            'week' => 'sometimes|date_format:Y-m-d',
            'tasks' => 'sometimes|string|in:active,completed',
            'habit_week' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:' . HabitCalendarService::MIN_DATE, 'before_or_equal:' . HabitCalendarService::MAX_DATE],
            'calendar_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ], [
            'habit_week.*' => t('plans.calendar_invalid_date'),
            'calendar_page.*' => t('plans.calendar_invalid_page'),
        ]);
        $user = AuthenticatedUser::get($request);
        $visibleCategoryIds = app(CategoryVisibilityService::class)->ids($user);
        $habitRequest = $request->duplicate(array_replace($request->query(), [
            'week' => $request->query('habit_week', today('Europe/Vilnius')->toDateString()),
        ]));
        $habitCalendar = app(HabitCalendarService::class)->build($habitRequest, $visibleCategoryIds, 'active');
        if ($request->header('X-Aurora-Habit-Calendar') === '1') {
            return response()->view('habits.calendar-content', [
                'calendar' => $habitCalendar,
                'status' => 'active',
                'calendarContext' => 'dashboard',
            ])->header('Cache-Control', 'private, no-store');
        }

        $data = $dashboard->build(
            $user,
            $visibleCategoryIds,
            $request->query('tasks') === 'completed' ? 'completed' : 'active',
            $request->query('week'),
            $streakVisibility
        );

        return view('dashboard.index', $data + ['habitCalendar' => $habitCalendar]);
    }
}
