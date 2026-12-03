<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\Preferences\CategoryVisibilityService;

use App\Models\{Task, Habit};
use App\Services\{TaskXpService, HabitCalendarService};
use Illuminate\Http\Request;

class PlansController extends Controller
{
    public function index(Request $request, string $locale): \Illuminate\Contracts\View\View|\Illuminate\Http\Response|string
    {
        $request->validate(['tab' => 'sometimes|string|in:goals,tasks,habits', 'status' => 'sometimes|string|in:active,planned,completed,archived,all', 'page' => 'sometimes|integer|min:1|max:1000000']);
        $tab = $request->query('tab', 'goals');
        if (!in_array($tab, ['goals', 'tasks', 'habits'], true))
            $tab = 'goals';
        if ($tab === 'goals')
            return app(GoalController::class)->index($locale, $request);

        $status = $request->query('status', 'active');
        if (!in_array($status, ['active', 'completed', 'archived', 'all'], true))
            $status = 'active';
        $visibleCategoryIds = app(CategoryVisibilityService::class)->ids(AuthenticatedUser::get($request));

        if ($tab === 'habits') {
            $request->validate([
                'week' => ['sometimes', 'required', 'date_format:Y-m-d', 'after_or_equal:1900-01-01', 'before_or_equal:2100-12-31'],
                'calendar_page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
            ], [
                'week.*' => t('plans.calendar_invalid_date'),
                'calendar_page.*' => t('plans.calendar_invalid_page'),
            ]);
            $calendar = app(HabitCalendarService::class)->build($request, $visibleCategoryIds, $status);
            if ($request->header('X-Aurora-Habit-Calendar') === '1') {
                return response()->view('habits.calendar-content', compact('calendar', 'status'))
                    ->header('Cache-Control', 'private, no-store');
            }
        }

        app(TaskXpService::class)->syncOpenTasks(AuthenticatedUser::get($request));
        $query = $tab === 'tasks' ? Task::ownedBy(AuthenticatedUser::get($request))->with('goal', 'category')
            : Habit::where('user_id', AuthenticatedUser::get($request)->id)->with('category', 'latestCompletion');
        $query->whereIn('category_id', $visibleCategoryIds);
        if ($status === 'archived')
            $query->whereNotNull('archived_at');
        else {
            $query->whereNull('archived_at');
            if ($tab === 'tasks' && $status !== 'all') {
                $status === 'completed' ? $query->whereNotNull('completed_at') : $query->whereNull('completed_at');
            }
        }
        $items = $query->orderByDesc('created_at')->orderByDesc('id')->paginate(15)->withQueryString();
        return $tab === 'tasks' ? view('tasks.index', compact('status', 'items'))
            : view('habits.index', compact('status', 'items', 'calendar'));
    }
}
