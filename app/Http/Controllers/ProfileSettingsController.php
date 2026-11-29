<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\User;
use App\Services\BadgeAwardingService;
use App\Services\BadgeCollectionService;
use App\Services\Preferences\MotivationProfileService;
use App\Services\TaskXpService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ProfileSettingsController extends Controller
{
    public function badges(Request $request, string $locale, BadgeCollectionService $service)
    {
        $data = $service->forUser($request->user());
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

    public function personalization(Request $request, string $locale, MotivationProfileService $profiles)
    {
        $user = $request->user();
        $preferences = $user->preferences;
        $assessment = $profiles->active($user);
        $categories = Category::query()->orderBy('order')->get();
        return view('profile.personalization', compact('user', 'preferences', 'assessment', 'categories'));
    }

    public function savePersonalization(Request $request, string $locale, TaskXpService $xp)
    {
        $data = $request->validate([
            'gamification_level' => ['required', Rule::in(['survey', 'hidden', 'subtle', 'prominent'])],
            'xp_mode' => ['required', Rule::in(['survey', 'manual', 'system'])],
            'show_streak' => ['required', Rule::in(['survey', 'show', 'hide'])],
            'priority_mode' => ['required', Rule::in(['survey', 'none', 'custom'])],
            'priority_category_ids' => ['sometimes', 'array'],
            'priority_category_ids.*' => ['integer', 'distinct', Rule::exists('categories', 'id')],
        ], ['required' => t('profile_settings.invalid_choice'), 'in' => t('profile_settings.invalid_choice'), 'exists' => t('profile_settings.invalid_choice'), 'integer' => t('profile_settings.invalid_choice'), 'array' => t('profile_settings.invalid_choice'), 'distinct' => t('profile_settings.invalid_choice')]);
        if ($data['priority_mode'] === 'custom' && empty($data['priority_category_ids'])) {
            throw ValidationException::withMessages(['priority_category_ids' => t('profile_settings.select_category')]);
        }
        DB::transaction(function () use ($request, $data, $xp) {
            $user = User::query()->whereKey($request->user()->id)->lockForUpdate()->firstOrFail();
            $previous = $xp->mode($user);
            $preferences = $user->preferences()->firstOrCreate([]);
            $preferences->forceFill([
                'gamification_level' => $data['gamification_level'] === 'survey' ? null : $data['gamification_level'],
                'xp_mode' => $data['xp_mode'] === 'survey' ? null : $data['xp_mode'],
                'show_streak' => match ($data['show_streak']) { 'show' => true, 'hide' => false, default => null},
                'priority_category_ids' => match ($data['priority_mode']) { 'survey' => null, 'none' => [], 'custom' => array_map('intval', $data['priority_category_ids'])},
                'confirmed_at' => now(),
            ])->save();
            $user->unsetRelation('preferences');
            $current = $xp->mode($user);
            if ($previous === 'manual' && $current === 'system')
                $xp->rememberManualPoints($user);
            if ($current === 'system')
                $xp->syncOpenTasks($user);
            elseif ($previous === 'system')
                $xp->restoreManualPoints($user);
        });
        return redirect()->route('profile.personalization', ['locale' => $locale])->with('success', t('profile_settings.saved'));
    }

    public function privacy(Request $request)
    {
        $user = $request->user();
        $participates = DB::table('community_participants')->where('user_id', $user->id)->exists();
        return view('profile.privacy', compact('user', 'participates'));
    }

    public function savePrivacy(Request $request, string $locale)
    {
        $data = $request->validate(['participate' => ['required', 'boolean']], ['participate.required' => t('community.invalid_participation'), 'participate.boolean' => t('community.invalid_participation')]);
        $user = $request->user();
        DB::transaction(function () use ($user, $data) {
            if ((bool) $data['participate']) {
                DB::table('community_participants')->insertOrIgnore(['user_id' => $user->id, 'joined_at' => now()]);
                BadgeAwardingService::check($user, 'general');
            } else {
                DB::table('community_participants')->where('user_id', $user->id)->delete();
            }
        });
        return redirect()->route('profile.privacy', ['locale' => $locale])->with('success', t('community.participation_saved'));
    }
}
