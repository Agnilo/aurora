<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Models\Category;
use App\Services\BadgeCollectionService;
use App\Services\ProfileService;
use App\Services\AggregateStatisticsConsentService;
use App\Services\Preferences\MotivationProfileService;
use Illuminate\Http\Request;

class ProfileSettingsController extends Controller
{
    public function badges(Request $request, string $locale, BadgeCollectionService $service): \Illuminate\Contracts\View\View|\Illuminate\Http\RedirectResponse
    {
        if (app(MotivationProfileService::class)->gamificationLevel(AuthenticatedUser::get($request)) === 'hidden') {
            return redirect()->route('progress.index', ['locale' => $locale]);
        }
        $data = $service->forUser(AuthenticatedUser::get($request));
        $category = $request->query('category', 'all');
        $state = $request->query('state', 'all');
        if (!is_string($category) || !array_key_exists($category, $data['categories']))
            $category = 'all';
        if (!in_array($state, ['all', 'earned', 'locked'], true))
            $state = 'all';
        $data['collection'] = $data['collection']->filter(fn($row) => ($category === 'all' || $row['category'] === $category)
            && ($state === 'all' || $row['earned'] === ($state === 'earned')))->values();
        return view('profile.badges', $data + compact('category', 'state'));
    }

    public function personalization(Request $request, string $locale, MotivationProfileService $profiles): \Illuminate\Contracts\View\View
    {
        $user = AuthenticatedUser::get($request);
        $preferences = $user->preferences;
        $assessment = $profiles->active($user);
        $categories = Category::query()->orderBy('order')->get();
        return view('profile.personalization', compact('user', 'preferences', 'assessment', 'categories'));
    }

    public function savePersonalization(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        /** @var array{gamification_level: string, xp_mode: string, show_streak: string, priority_mode: string, priority_category_ids?: array<array-key, int|string|bool|float>} $data */
        $data = $request->validate([
            'gamification_level' => ['required', 'string', 'in:survey,hidden,subtle,prominent'],
            'xp_mode' => ['required', 'string', 'in:survey,system,manual'],
            'show_streak' => ['required', 'string', 'in:survey,show,hide'],
            'priority_mode' => ['required', 'string', 'in:survey,none,custom'],
            'priority_category_ids' => ['exclude_unless:priority_mode,custom', 'required_if:priority_mode,custom', 'array', 'min:1'],
            'priority_category_ids.*' => ['required', 'integer', 'distinct', 'exists:categories,id'],
        ], [
            'priority_category_ids.required_if' => t('profile_settings.select_category'),
            'priority_category_ids.min' => t('profile_settings.select_category'),
        ]);
        app(\App\Services\Preferences\PreferenceUpdateService::class)->apply(AuthenticatedUser::get($request), $data);
        return redirect()->route('profile.personalization', ['locale' => $locale])->with('success', t('profile_settings.saved'));
    }

    public function privacy(Request $request, ProfileService $profiles, \App\Services\InteractionService $interactions, AggregateStatisticsConsentService $consent): \Illuminate\Contracts\View\View
    {
        $user = AuthenticatedUser::get($request);
        $participates = $profiles->participates($user);
        $interactionEnabled = $interactions->enabled($user);
        $aggregateEnabled = $consent->enabled($user);
        return view('profile.privacy', compact('user', 'participates', 'interactionEnabled', 'aggregateEnabled'));
    }

    public function savePrivacy(Request $request, string $locale, ProfileService $profiles): \Illuminate\Http\RedirectResponse
    {
        /** @var array{participate: bool|0|1|'0'|'1'} $data Validated by the rules below. */
        $data = $request->validate(['participate' => ['required', 'boolean']], ['participate.required' => t('community.invalid_participation'), 'participate.boolean' => t('community.invalid_participation')]);
        $profiles->setParticipation(AuthenticatedUser::get($request), (bool) $data['participate']);
        return redirect()->route('profile.privacy', ['locale' => $locale])->with('success', t('community.participation_saved'));
    }
}
