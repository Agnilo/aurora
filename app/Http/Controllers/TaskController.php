<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Models\Task;
use App\Services\{ActivityEditorService, TaskXpService, TaskService};
use Illuminate\Http\Request;

class TaskController extends Controller
{
    public function __construct(private readonly ActivityEditorService $editor)
    {
    }

    public function create(Request $request, string $locale): \Illuminate\Contracts\View\View
    {
        $request->validate(['goal' => 'nullable|integer', 'calendar_date' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31', 'calendar_view' => 'nullable|in:month,week,day']);
        $task = new Task(['goal_id' => $request->query('goal'), 'scheduled_on' => $request->query('calendar_date')]);
        if ($task->goal_id) {
            abort_unless(AuthenticatedUser::get($request)->goals()->whereNotNull('category_id')->whereKey($task->goal_id)->exists(), 404);
        }
        return view('plans.task-form', $this->editor->formData(AuthenticatedUser::get($request), $task));
    }

    public function edit(Request $request, string $locale, Task $task): \Illuminate\Contracts\View\View
    {
        $this->authorizeTask($request, $task);
        app(TaskXpService::class)->syncOpenTasks(AuthenticatedUser::get($request));
        return view('plans.task-form', $this->editor->formData(AuthenticatedUser::get($request), $task->fresh() ?? abort(404)));
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $request->validate(['calendar_date' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31', 'calendar_view' => 'nullable|in:month,week,day']);
        $task = new Task(['user_id' => AuthenticatedUser::get($request)->id]);
        $this->editor->saveTask($request, $task);
        if ($request->filled('calendar_date')) {
            return redirect()->route('calendar.index', ['locale' => $locale, 'date' => $task->scheduled_on?->toDateString() ?? $request->query('calendar_date'), 'view' => $request->query('calendar_view', 'day')])->with('success', t('plans.saved'));
        }
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'tasks'])->with('success', t('plans.saved'));
    }

    public function update(Request $request, string $locale, Task $task): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $this->editor->saveTask($request, $task);
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'tasks'])->with('success', t('plans.saved'));
    }

    public function archive(Request $request, string $locale, Task $task): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $this->editor->toggleTaskArchive($task);
        return back();
    }

    private function authorizeTask(Request $request, Task $task): void
    {
        abort_unless((int) $task->user_id === (int) AuthenticatedUser::get($request)->id, 403);
    }

    public function toggleComplete(Request $request, string $locale, Task $task): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeTask($request, $task);
        $request->validate(['completed' => 'sometimes|boolean', 'direction' => 'sometimes|required|in:increase,decrease']);
        $result = app(TaskService::class)->toggleComplete(
            $task,
            (int) AuthenticatedUser::get($request)->id,
            $request->has('completed') ? $request->boolean('completed') : null,
            $request->has('direction') ? $request->string('direction')->toString() : null,
        );
        if (
            $request->expectsJson() && (
                ($request->has('direction') && ($result['reload'] ?? false))
                || $request->header('X-Aurora-Plan-Completion') === '1'
            )
        ) {
            $request->session()->flash('completion_notice', $result['completion_notice']);
        }
        return $request->expectsJson() ? response()->json($result) : back()->with('completion_notice', $result['completion_notice']);
    }
}
