<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Services\BadgeAwardingService;
use App\Services\BadgeCollectionService;
use App\Services\Preferences\MotivationProfileService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ProfileSettingsController extends Controller
{
    public function badges(Request $request, string $locale, BadgeCollectionService $service)
    {
        if (app(MotivationProfileService::class)->gamificationLevel($request->user()) === 'hidden') {
            return redirect()->route('progress.index', ['locale' => $locale]);
        }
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

    public function savePersonalization(Request $request, string $locale)
    {
        abort(403);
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
