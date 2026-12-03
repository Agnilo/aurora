<?php

namespace App\Http\Controllers\Preferences;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Services\Preferences\AssessmentFlowService;
use App\Services\Preferences\OnboardingAssessmentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OnboardingController extends Controller
{
    public function create(Request $request, string $locale, AssessmentFlowService $flow): View
    {
        $questions = $flow->questions();

        return view('preferences.onboarding', [
            'settingsQuestions' => $questions->whereNull('profile_dimension'),
            'profileQuestions' => $questions->whereNotNull('profile_dimension'),
            'categoryNames' => Category::query()->get()->mapWithKeys(fn($category) => [$category->id => $category->translatedName()]),
        ]);
    }

    public function store(Request $request, string $locale, OnboardingAssessmentService $service, AssessmentFlowService $flow): RedirectResponse
    {
        /** @var array{answers: array<array-key, mixed>} $validated Validated by the rules below. */
        $validated = $request->validate([
            'answers' => ['required', 'array', 'max:100'],
        ]);
        $service->validateAnswers($validated['answers'], false);

        if (!$request->user()) {
            $request->session()->put('onboarding.pending', [
                'answers' => $validated['answers'],
                'version' => OnboardingAssessmentService::QUESTIONNAIRE_VERSION,
                'locale' => app()->getLocale(),
            ]);

            return redirect()->route('register', ['locale' => $locale]);
        }

        $flow->completeOnboarding($request->user(), $validated['answers']);

        return redirect()->route('dashboard', ['locale' => $locale]);
    }

    public function result(Request $request, string $locale, int $assessment): View
    {
        $record = \App\Support\AuthenticatedUser::get($request)->assessments()
            ->whereNotNull('completed_at')->findOrFail($assessment);

        return view('preferences.result', ['assessment' => $record]);
    }
}
