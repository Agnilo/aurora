<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Models\Habit;
use App\Services\{ActivityEditorService, TaskXpService, HabitService};
use App\Services\Preferences\AdaptiveFeedbackService;
use Illuminate\Http\Request;

class HabitController extends Controller
{
    public function __construct(private readonly ActivityEditorService $editor)
    {
    }

    public function create(Request $request, string $locale): \Illuminate\Contracts\View\View
    {
        $this->validateContext($request);
        $habit = $this->editor->newHabit(
            AuthenticatedUser::get($request),
            $request->query('calendar_date'),
            $request->filled('source_task') ? (int) $request->query('source_task') : null,
            $request->filled('goal') ? (int) $request->query('goal') : null,
        );
        return view('plans.habit-form', $this->editor->formData(AuthenticatedUser::get($request), $habit));
    }

    public function edit(Request $request, string $locale, Habit $habit): \Illuminate\Contracts\View\View
    {
        $this->authorizeHabit($request, $habit);
        app(TaskXpService::class)->syncOpenTasks(AuthenticatedUser::get($request));
        return view('plans.habit-form', $this->editor->formData(AuthenticatedUser::get($request), $habit->fresh() ?? abort(404)));
    }

    public function store(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $this->validateContext($request);
        $habit = new Habit(['user_id' => AuthenticatedUser::get($request)->id]);
        $this->editor->saveHabit($request, $habit);
        if ($request->filled('calendar_date')) {
            return redirect()->route('calendar.index', ['locale' => $locale, 'date' => $habit->starts_on->toDateString(), 'view' => $request->query('calendar_view', 'day')])->with('success', t('plans.saved'));
        }
        if ($habit->goal_id && (string) $habit->goal_id === $request->query('goal')) {
            return redirect()->route('goals.show', ['locale' => $locale, 'goal' => $habit->goal_id])->with('success', t('plans.saved'));
        }
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'habits'])->with('success', t('plans.saved'));
    }

    public function update(Request $request, string $locale, Habit $habit): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeHabit($request, $habit);
        $this->editor->saveHabit($request, $habit);
        return redirect()->route('plans.index', ['locale' => $locale, 'tab' => 'habits'])->with('success', t('plans.saved'));
    }

    public function complete(Request $request, string $locale, Habit $habit): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->authorizeHabit($request, $habit);
        if ($request->has('direction')) {
            $request->validate(['direction' => 'required|in:increase,decrease']);
            $result = app(HabitService::class)->changeQuantity($habit, $request->string('direction')->toString());
            $notice = $result['reward'] === null ? null : app(AdaptiveFeedbackService::class)->completion(AuthenticatedUser::get($request), 'habit', $result['reward']);
            if ($request->expectsJson()) {
                if ($result['reload']) {
                    $request->session()->flash('completion_notice', $notice);
                }
                unset($result['reward']);
                return response()->json($result);
            }
            return back()->with('completion_notice', $notice);
        }
        $request->validate(['completed' => 'required|boolean']);
        $reward = app(HabitService::class)->complete($habit, $request->boolean('completed'));
        $notice = $reward === null ? null : app(AdaptiveFeedbackService::class)->completion(AuthenticatedUser::get($request), 'habit', $reward);
        if ($request->expectsJson()) {
            if ($request->header('X-Aurora-Plan-Completion') === '1') {
                $request->session()->flash('completion_notice', $notice);
            }
            return response()->json(['success' => true, 'completion_notice' => $notice]);
        }
        return back()->with('completion_notice', $notice);
    }

    public function archive(Request $request, string $locale, Habit $habit): \Illuminate\Http\RedirectResponse
    {
        $this->authorizeHabit($request, $habit);
        $habit->update(['archived_at' => $habit->archived_at ? null : now()]);
        return back();
    }

    private function authorizeHabit(Request $request, Habit $habit): void
    {
        abort_unless((int) $habit->user_id === (int) AuthenticatedUser::get($request)->id, 403);
    }

    private function validateContext(Request $request): void
    {
        $request->validate(['goal' => 'nullable|integer', 'source_task' => 'nullable|integer', 'calendar_date' => 'nullable|date_format:Y-m-d|after_or_equal:1900-01-01|before_or_equal:2100-12-31', 'calendar_view' => 'nullable|in:month,week,day']);
    }
}
