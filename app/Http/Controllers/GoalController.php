<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\Preferences\CategoryVisibilityService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use App\Models\Category;
use App\Models\Goal;
use App\Models\GoalType;
use App\Models\GoalStatus;
use App\Models\GoalPriority;
use App\Models\Task;
use App\Models\TaskType;
use App\Models\TaskStatus;
use App\Models\TaskPriority;
use App\Models\Preferences\UserPreference;
use App\Services\GoalService;
use App\Services\TaskXpService;

class GoalController extends Controller
{
    public function index(string $locale, Request $request): \Illuminate\Contracts\View\View|string
    {
        $request->validate(['category' => 'nullable|integer|exists:categories,id', 'status' => 'sometimes|string|in:active,planned,completed,all', 'page' => 'sometimes|integer|min:1|max:1000000']);
        app(TaskXpService::class)->syncOpenTasks(AuthenticatedUser::get($request));

        $user = AuthenticatedUser::get($request);
        $categoryVisibility = app(CategoryVisibilityService::class);
        $visibleCategoryIds = $categoryVisibility->ids($user);
        $categories = $categoryVisibility->categories($user);
        $categoryLevels = AuthenticatedUser::get()
            ->categoryLevels()
            ->with('category')
            ->get()
            ->keyBy('category_id');

        $activeCategory = null;
        $statusFilter = $request->query('status', 'active');
        if (!in_array($statusFilter, ['active', 'planned', 'completed', 'all'], true)) {
            $statusFilter = 'active';
        }

        $baseGoalsQuery = Goal::with(['category', 'milestones.tasks', 'directTasks.category', 'status', 'priority', 'type'])
            ->where('user_id', $user->id)
            ->whereIn('category_id', $visibleCategoryIds);

        if ($request->has('category') && $request->category !== null) {
            $activeCategory = $categories->find($request->integer('category'));
            if ($activeCategory) {
                $baseGoalsQuery->where('category_id', $activeCategory->id);
            }
        }

        match ($statusFilter) {
            'completed' => $baseGoalsQuery->where('is_completed', true),
            'planned' => $baseGoalsQuery->whereHas('status', fn($q) => $q->whereRaw('LOWER(name) = ?', ['planned'])),
            'all' => null,
            default => $baseGoalsQuery->where('is_completed', false),
        };

        $favoriteGoals = (clone $baseGoalsQuery)->where('is_favorite', true)->get();
        $importantGoals = (clone $baseGoalsQuery)->where('is_important', true)->get();
        $goals = (clone $baseGoalsQuery)->where('is_important', false)->paginate(10)->withQueryString();

        if ($request->ajax()) {
            return view('goals.partials.content', [
                'activeCategory' => $activeCategory,
                'importantGoals' => $importantGoals,
                'goals' => $goals,
                'statusFilter' => $statusFilter,
            ])->render();
        }

        return view('goals.index', [
            'categories' => $categories,
            'activeCategory' => $activeCategory,
            'categoryLevels' => $categoryLevels,
            'goals' => $goals,
            'favoriteGoals' => $favoriteGoals,
            'importantGoals' => $importantGoals,
            'statusFilter' => $statusFilter,
        ]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('goals.create', $this->formData(AuthenticatedUser::get()));
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $taskXp = app(TaskXpService::class);
        $systemXp = $taskXp->mode(AuthenticatedUser::get($request)) === UserPreference::XP_SYSTEM;

        /** @var array<string, mixed> $validated Validated by the rules below. */
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'category_id' => 'required|integer|exists:categories,id',
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'deadline' => ['nullable', 'date_format:Y-m-d', Rule::when(is_string($request->input('start_date')) && $request->filled('start_date'), 'after_or_equal:start_date')],
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', Rule::when(is_string($request->input('start_date')) && $request->filled('start_date'), 'after_or_equal:start_date')],
            'is_favorite' => 'nullable|boolean',
            'is_important' => 'nullable|boolean',
            'visibility' => 'nullable|string|in:private,shared,public',
            'reminder_date' => 'nullable|date_format:Y-m-d\\TH:i',
            'tags' => 'nullable|string|max:1000',
            'priority_id' => 'nullable|integer|exists:goal_priorities,id',
            'status_id' => 'nullable|integer|exists:goal_statuses,id',
            'type_id' => 'nullable|integer|exists:goal_types,id',
            'milestones' => 'sometimes|array|max:100',
            'milestones.*' => 'array:id,title,deadline,tasks',
            'milestones.*.id' => 'prohibited',
            'milestones.*.tasks.*.id' => 'prohibited',
            'milestones.*.title' => 'required|string|max:255',
            'milestones.*.deadline' => 'nullable|date_format:Y-m-d',
            'milestones.*.tasks' => 'sometimes|array|max:100',
            'milestones.*.tasks.*' => 'array:id,title,points,status_id,type_id,priority_id',
            'milestones.*.tasks.*.title' => 'required|string|max:255',
            'milestones.*.tasks.*.points' => [Rule::excludeIf($systemXp), 'required', 'integer', 'min:0', 'max:100000'],
            'milestones.*.tasks.*.status_id' => 'nullable|integer|exists:task_statuses,id',
            'milestones.*.tasks.*.type_id' => 'nullable|integer|exists:task_types,id',
            'milestones.*.tasks.*.priority_id' => [Rule::excludeIf(!$systemXp), 'required', 'integer', Rule::exists('task_priorities', 'id')->whereIn('name', ['Low', 'Medium', 'High'])],
        ]);

        $validated['user_id'] = Auth::id();
        $createdGoal = app(GoalService::class)->create($validated, $systemXp);

        if ($request->boolean('open_goal'))
            return redirect()->route('goals.show', ['locale' => $locale, 'goal' => $createdGoal]);
        return redirect()->route('goals.index', ['locale' => $locale])
            ->with('success', t('goals.created'));
    }

    public function show(string $locale, Goal $goal): \Illuminate\Contracts\View\View
    {
        if ($goal->user_id !== auth()->id()) {
            abort(403);
        }

        $goal->load([
            'category',
            'status',
            'priority',
            'milestones.tasks.status',
            'habits' => fn($query) => $query->with('category', 'latestCompletion')->orderBy('title'),
        ]);

        $milestonesCount = $goal->milestones->count();
        $tasksCount = $goal->tasks->filter(fn($task) => !$task->archived_at || $task->completed_at)->count();
        $doneTasksCount = $goal->tasks->filter(fn($task) => !$task->archived_at || $task->completed_at)->whereNotNull('completed_at')->count();
        $progressPercent = $tasksCount > 0 ? round(($doneTasksCount / $tasksCount) * 100) : 0;

        return view('goals.show', compact('goal', 'milestonesCount', 'tasksCount', 'doneTasksCount', 'progressPercent'));
    }

    public function edit(string $locale, int|string $id): \Illuminate\Contracts\View\View
    {
        $user = AuthenticatedUser::get();
        app(TaskXpService::class)->syncOpenTasks($user);
        $goal = $user->goals()->with('milestones.tasks')->findOrFail($id);
        return view('goals.edit', ['goal' => $goal] + $this->formData($user));
    }

    /**
     * @return array<string, mixed>
     */
    private function formData(\App\Models\User $user): array
    {
        $xpMode = app(TaskXpService::class)->mode($user);
        $statuses = GoalStatus::orderBy('order')->get();
        $priorities = GoalPriority::orderBy('order')->get();
        $types = GoalType::orderBy('order')->get();
        $categories = Category::orderBy('order')->get();
        $taskStatuses = TaskStatus::orderBy('order')->get();
        $taskTypes = TaskType::orderBy('order')->get();
        $taskPriorities = TaskPriority::orderBy('order')->get();
        $taskCategories = Category::orderBy('order')->get();

        return compact('statuses', 'priorities', 'types', 'categories', 'taskStatuses', 'taskTypes', 'taskPriorities', 'taskCategories', 'xpMode');
    }

    public function update(Request $request, string $locale, int|string $id): \Illuminate\Http\RedirectResponse
    {
        app(GoalService::class)->update(
            AuthenticatedUser::get($request),
            $id,
            fn(Goal $goal, bool $systemXp) => $this->validateUpdate($request, $goal, $systemXp)
        );

        return redirect()->route('goals.index', ['locale' => $locale])
            ->with('success', t('goals.updated'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validateUpdate(Request $request, Goal $goal, bool $systemXp): array
    {
        /** @var array<string, mixed> $validated Validated by the rules below. */
        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string|max:10000',
            'category_id' => 'required|integer|exists:categories,id',
            'color' => ['nullable', 'string', 'regex:/^#[0-9a-fA-F]{6}$/D'],
            'deadline' => ['nullable', 'date_format:Y-m-d', Rule::when(is_string($request->input('start_date')) && $request->filled('start_date'), 'after_or_equal:start_date')],
            'start_date' => 'nullable|date_format:Y-m-d',
            'end_date' => ['nullable', 'date_format:Y-m-d', Rule::when(is_string($request->input('start_date')) && $request->filled('start_date'), 'after_or_equal:start_date')],
            'is_favorite' => 'nullable|boolean',
            'is_important' => 'nullable|boolean',
            'visibility' => 'nullable|string|in:private,shared,public',
            'reminder_date' => 'nullable|date_format:Y-m-d\\TH:i',
            'priority_id' => 'nullable|integer|exists:goal_priorities,id',
            'status_id' => 'nullable|integer|exists:goal_statuses,id',
            'type_id' => 'nullable|integer|exists:goal_types,id',
            'tags' => 'nullable|string|max:1000',
            'milestones' => 'sometimes|array|max:100',
            'milestones.*' => 'array:id,title,deadline,tasks',
            'milestones.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('milestones', 'id')->where('goal_id', $goal->id),
            ],
            'milestones.*.title' => 'required|string|max:255',
            'milestones.*.deadline' => 'nullable|date_format:Y-m-d',
            'milestones.*.tasks' => 'sometimes|array|max:100',
            'milestones.*.tasks.*' => 'array:id,title,points,status_id,type_id,priority_id',
            'milestones.*.tasks.*.id' => [
                'nullable',
                'integer',
                'distinct',
                Rule::exists('tasks', 'id')->whereIn('milestone_id', $goal->milestones->modelKeys()),
            ],
            'milestones.*.tasks.*.title' => 'required|string|max:255',
            'milestones.*.tasks.*.points' => [Rule::excludeIf($systemXp), 'nullable', 'integer', 'min:0', 'max:100000'],
            'milestones.*.tasks.*.status_id' => 'nullable|integer|exists:task_statuses,id',
            'milestones.*.tasks.*.type_id' => 'nullable|integer|exists:task_types,id',
            'milestones.*.tasks.*.priority_id' => [Rule::excludeIf(!$systemXp), 'nullable', 'integer', Rule::exists('task_priorities', 'id')->whereIn('name', ['Low', 'Medium', 'High'])],
        ]);

        // A task must also belong to its submitted milestone, not just this goal.
        /** @var array<array-key, array{id?: int|string|bool|float|null, tasks?: array<array-key, array{id?: int|string|bool|float|null, priority_id?: int|string|bool|float|null, points?: int|string|bool|float|null}>}> $milestones */
        $milestones = $validated['milestones'] ?? [];
        foreach ($milestones as $mIndex => $milestoneData) {
            foreach (($milestoneData['tasks'] ?? []) as $tIndex => $taskData) {
                if ($systemXp && empty($taskData['id']) && empty($taskData['priority_id'])) {
                    throw ValidationException::withMessages([
                        "milestones.$mIndex.tasks.$tIndex.priority_id" => t('goals.missing_priority'),
                    ]);
                }
                if (!$systemXp && empty($taskData['id']) && !isset($taskData['points'])) {
                    throw ValidationException::withMessages([
                        "milestones.$mIndex.tasks.$tIndex.points" => t('goals.missing_points'),
                    ]);
                }
                if (
                    !empty($taskData['id']) && !Task::whereKey($taskData['id'])
                        ->where('milestone_id', $milestoneData['id'] ?? null)->exists()
                ) {
                    throw ValidationException::withMessages([
                        "milestones.$mIndex.tasks.$tIndex.id" => t('goals.invalid_task'),
                    ]);
                }
            }
        }
        return $validated;
    }

    public function destroy(string $locale, int|string $id): \Illuminate\Http\RedirectResponse
    {
        app(GoalService::class)->delete(AuthenticatedUser::get(), $id);
        return redirect()->route('goals.index', ['locale' => $locale])
            ->with('success', t('goals.deleted'));
    }
}
