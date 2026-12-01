<?php

namespace App\Http\Controllers\Preferences;

use App\Http\Controllers\Controller;
use App\Services\Preferences\AssessmentFlowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class MotivationController extends Controller
{
    public function create(Request $request, string $locale, AssessmentFlowService $flow): View
    {
        return view('preferences.onboarding', [
            'settingsQuestions' => collect(),
            'profileQuestions' => $flow->openMotivation($request->user()),
            'motivationOnly' => true,
        ]);
    }

    public function store(Request $request, string $locale, AssessmentFlowService $flow): RedirectResponse
    {
        $data = $request->validate(['answers' => ['required', 'array', 'max:100']]);
        $assessment = $flow->completeMotivation($request->user(), $data['answers']);

        return redirect()->route('preferences.onboarding.result', ['locale' => $locale, 'assessment' => $assessment->id]);
    }

    public function later(Request $request, string $locale, AssessmentFlowService $flow): RedirectResponse
    {
        $flow->postponeMotivation($request->user());
        return redirect()->route('dashboard', ['locale' => $locale]);
    }
}
