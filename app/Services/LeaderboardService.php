<?php

namespace App\Services;

use App\Models\Goal;
use App\Models\User;
use App\Services\Preferences\AdaptiveGamificationService;
use App\Services\Preferences\MotivationProfileService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

class LeaderboardService
{
    public function __construct(
        private readonly CommunityActivityService $community,
        private readonly MotivationProfileService $profiles,
        private readonly ProfileService $profile,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function pageData(User $viewer, mixed $requestedTab, mixed $requestedMetric): array
    {
        $viewerId = (int) $viewer->id;
        $participates = $this->profile->participates($viewer);
        if (!$participates) {
            return compact('participates');
        }
        $types = AdaptiveGamificationService::communityTypes(
            $this->profiles->scores($viewer),
            $this->profiles->gamificationLevel($viewer),
            $viewer->preferences?->player_type_override
        );
        $defaultTab = count($types) === 1 ? match ($types[0]) {
            'player' => 'weekly',
            'socializer' => 'members',
            default => 'overview',
        } : 'overview';
        $tab = $requestedTab ?? $defaultTab;
        if (!in_array($tab, ['overview', 'weekly', 'members'], true)) {
            $tab = $defaultTab;
        }
        $metric = $requestedMetric === 'activities' ? 'activities' : 'active_days';
        $now = CarbonImmutable::now(\Illuminate\Support\Facades\Config::string('app.timezone'));
        $weekStart = $now->startOfWeek(CarbonImmutable::MONDAY);
        $weekEnd = $weekStart->addDays(6);
        $previousStart = $weekStart->subWeek();
        $cutoff = $now->addSecond();
        $days = collect(range(0, 6))->map(fn($offset) => $weekStart->addDays($offset));

        $current = $this->community->activity($weekStart, $cutoff, $viewerId, $tab !== 'members');
        $previous = $this->community->activity($previousStart, $cutoff->subWeek(), $viewerId, false);
        $own = $current[$viewerId] ?? CommunityActivityService::emptyStats();
        $ownPrevious = $previous[$viewerId] ?? CommunityActivityService::emptyStats();
        $shared = $current;
        $membersCount = DB::table('community_participants')->count();
        $activeMembers = count(array_filter($shared, fn($stats) => $stats['active_days'] > 0));
        $communityActivities = array_sum(array_column($shared, 'activities'));
        $completedGoals = $tab === 'overview' ? Goal::query()->where('is_completed', true)
            ->whereIn('user_id', $this->community->participants())->count() : 0;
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
                ->whereIn('id', $this->community->participants())->with('detailsRelation')->get()->keyBy('id');
        } elseif ($tab === 'members') {
            $members = User::query()->whereIn('id', $this->community->participants())
                ->with('detailsRelation')->orderBy('name')->orderBy('id')->paginate(24)->appends(['tab' => 'members']);
        }
        $personalFirst = !in_array('philanthropist', $types, true);
        return compact('viewer', 'participates', 'tab', 'metric', 'weekStart', 'weekEnd', 'now', 'days', 'own', 'ownPrevious', 'membersCount', 'activeMembers', 'communityActivities', 'completedGoals', 'ranking', 'rankingUsers', 'ownRank', 'members', 'personalFirst');
    }
}
