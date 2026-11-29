<?php

namespace App\Http\Controllers;

use App\Models\Goal;
use App\Models\User;
use App\Services\CommunityActivityService;
use App\Services\Preferences\AdaptiveGamificationService;
use App\Services\Preferences\MotivationProfileService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class LeaderboardController extends Controller
{
    public function index(Request $request, string $locale, CommunityActivityService $community, MotivationProfileService $profiles)
    {
        $viewer = $request->user();
        $viewerId = (int) $viewer->id;
        $participates = DB::table('community_participants')->where('user_id', $viewerId)->exists();

        if (!$participates) {
            return view('leaderboard.index', compact('participates'));
        }

        $types = AdaptiveGamificationService::focusTypes(
            $profiles->scores($viewer),
            $profiles->gamificationLevel($viewer),
            $viewer->preferences?->player_type_override
        );
        $defaultTab = count($types) === 1 ? match ($types[0]) {
            'player' => 'weekly',
            'socializer' => 'members',
            default => 'overview',
        } : 'overview';
        $tab = $request->query('tab', $defaultTab);
        if (!in_array($tab, ['overview', 'weekly', 'members'], true)) {
            $tab = $defaultTab;
        }
        $metric = $request->query('metric') === 'activities' ? 'activities' : 'active_days';

        $now = CarbonImmutable::now(config('app.timezone'));
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $previousStart = $weekStart->subWeek();
        $cutoff = $now->addSecond();
        $days = collect(range(0, 6))->map(fn($offset) => $weekStart->addDays($offset));

        $current = $community->activity($weekStart, $cutoff, $viewerId, $tab !== 'members');
        $previous = $community->activity($previousStart, $cutoff->subWeek(), $viewerId, false);
        $own = $current[$viewerId] ?? CommunityActivityService::emptyStats();
        $ownPrevious = $previous[$viewerId] ?? CommunityActivityService::emptyStats();
        $shared = $current;

        $membersCount = DB::table('community_participants')->count();
        $activeMembers = count(array_filter($shared, fn($stats) => $stats['active_days'] > 0));
        $communityActivities = array_sum(array_column($shared, 'activities'));
        $completedGoals = $tab === 'overview' ? Goal::query()->where('is_completed', true)
            ->whereIn('user_id', $community->participants())->count() : 0;
        $ranking = [];
        $rankingUsers = collect();
        $ownRank = null;
        $members = null;

        if (in_array($tab, ['overview', 'weekly'], true)) {
            $rankingMetric = $tab === 'weekly' ? $metric : 'active_days';
            $allRanked = CommunityActivityService::rank($shared, $rankingMetric);
            foreach ($allRanked as $row) {
                if ($row['user_id'] === $viewerId) {
                    $ownRank = $row['rank'];
                    break;
                }
            }
            $ranking = array_slice($allRanked, 0, $tab === 'weekly' ? 50 : 4);
            $rankingUsers = User::query()->whereIn('id', array_column($ranking, 'user_id'))
                ->whereIn('id', $community->participants())->with('detailsRelation')->get()->keyBy('id');
        } elseif ($tab === 'members') {
            $members = User::query()->whereIn('id', $community->participants())
                ->with('detailsRelation')->orderBy('name')->orderBy('id')->paginate(24)->appends(['tab' => 'members']);
        }

        $personalFirst = !in_array('philanthropist', $types, true);

        return view('leaderboard.index', compact(
            'viewer',
            'participates',
            'tab',
            'metric',
            'weekStart',
            'weekEnd',
            'now',
            'days',
            'own',
            'ownPrevious',
            'membersCount',
            'activeMembers',
            'communityActivities',
            'completedGoals',
            'ranking',
            'rankingUsers',
            'ownRank',
            'members',
            'personalFirst'
        ));
    }

    public function participation(Request $request, string $locale)
    {
        $validated = $request->validate(['participate' => ['required', 'boolean']], [
            'participate.required' => t('community.invalid_participation'),
            'participate.boolean' => t('community.invalid_participation'),
        ]);
        $userId = (int) $request->user()->id;
        if ((bool) $validated['participate']) {
            DB::table('community_participants')->insertOrIgnore(['user_id' => $userId, 'joined_at' => now()]);
            \App\Services\BadgeAwardingService::check($request->user(), 'general');
        } else {
            DB::table('community_participants')->where('user_id', $userId)->delete();
        }
        return redirect()->route('leaderboard.index', ['locale' => $locale, 'tab' => 'overview'])
            ->with('success', t('community.participation_saved'));
    }
}
