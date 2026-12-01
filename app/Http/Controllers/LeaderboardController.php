<?php

namespace App\Http\Controllers;

use App\Services\LeaderboardService;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request, string $locale, LeaderboardService $leaderboard)
    {
        return view('leaderboard.index', $leaderboard->pageData(
            $request->user(),
            $request->query('tab'),
            $request->query('metric')
        ));
    }

    public function participation(Request $request, string $locale, ProfileService $profile)
    {
        $validated = $request->validate(['participate' => ['required', 'boolean']], [
            'participate.required' => t('community.invalid_participation'),
            'participate.boolean' => t('community.invalid_participation'),
        ]);
        $profile->setParticipation($request->user(), (bool) $validated['participate']);
        return redirect()->route('leaderboard.index', ['locale' => $locale, 'tab' => 'overview'])
            ->with('success', t('community.participation_saved'));
    }
}
