<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\LeaderboardService;
use App\Services\ProfileService;
use Illuminate\Http\Request;

class LeaderboardController extends Controller
{
    public function index(Request $request, string $locale, LeaderboardService $leaderboard): \Illuminate\Contracts\View\View
    {
        return view('leaderboard.index', $leaderboard->pageData(
            AuthenticatedUser::get($request),
            $request->query('tab'),
            $request->query('metric')
        ));
    }

    public function participation(Request $request, string $locale, ProfileService $profile): \Illuminate\Http\RedirectResponse
    {
        /** @var array{participate: bool|0|1|'0'|'1'} $validated Validated by the rules below. */
        $validated = $request->validate(['participate' => ['required', 'boolean']], [
            'participate.required' => t('community.invalid_participation'),
            'participate.boolean' => t('community.invalid_participation'),
        ]);
        $profile->setParticipation(AuthenticatedUser::get($request), (bool) $validated['participate']);
        return redirect()->route('leaderboard.index', ['locale' => $locale, 'tab' => 'overview'])
            ->with('success', t('community.participation_saved'));
    }
}
