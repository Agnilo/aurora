<?php

namespace App\Http\Controllers;

use App\Services\Preferences\MotivationOverviewService;
use App\Services\Preferences\WeeklyReflectionService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

final class MotivationOverviewController extends Controller
{
    public function index(Request $request, string $locale, MotivationOverviewService $overview, WeeklyReflectionService $weekly): View
    {
        $user = AuthenticatedUser::get($request);
        $data = $overview->pageData($user, $request->query('compare'));
        $weekData = $weekly->pageData($user, $request->query('week'));
        $recommendations = app(\App\Services\Preferences\WeeklyRecommendationService::class)
            ->build($weekData, $data['layout'] ?? null);
        return view('progress.motivation', $data + [
            'weekly' => $weekData,
            'weeklyRecommendations' => $recommendations,
        ]);
    }

    public function saveReflection(Request $request, string $locale, WeeklyReflectionService $weekly): RedirectResponse
    {
        /** @var array{week: string, operation: 'save'|'delete', factors?: array<array-key, string>, compare?: string|null} $data Validated by the rules below. */
        $data = $request->validate([
            'week' => ['required', 'string', 'date_format:Y-m-d'],
            'operation' => ['required', Rule::in(['save', 'delete'])],
            'factors' => ['required_if:operation,save', 'array', 'max:12'],
            'factors.*' => ['string', 'distinct', Rule::in(WeeklyReflectionService::FACTORS)],
            'compare' => ['nullable', 'string', 'max:30'],
        ], [
            'week.required' => t('progress.weekly_invalid_week'),
            'week.string' => t('progress.weekly_invalid_week'),
            'week.date_format' => t('progress.weekly_invalid_week'),
            'operation.required' => t('progress.weekly_invalid_factors'),
            'operation.in' => t('progress.weekly_invalid_factors'),
            'factors.required_if' => t('progress.weekly_invalid_factors'),
            'factors.array' => t('progress.weekly_invalid_factors'),
            'factors.max' => t('progress.weekly_invalid_factors'),
            'factors.*.string' => t('progress.weekly_invalid_factors'),
            'factors.*.distinct' => t('progress.weekly_invalid_factors'),
            'factors.*.in' => t('progress.weekly_invalid_factors'),
            'compare.string' => t('progress.weekly_invalid_factors'),
            'compare.max' => t('progress.weekly_invalid_factors'),
        ]);
        $user = AuthenticatedUser::get($request);
        if ($data['operation'] === 'delete') {
            $weekly->delete($user, $data['week']);
        } else {
            $weekly->save($user, $data['week'], array_values($data['factors'] ?? []));
        }
        return redirect()->to(route('progress.motivation', [
            'locale' => $locale,
            'week' => $data['week'],
            'compare' => $data['compare'] ?? 'none',
        ]) . '#weekly-review')->with('success', t($data['operation'] === 'delete' ? 'progress.weekly_deleted' : 'progress.weekly_saved'));
    }
}
