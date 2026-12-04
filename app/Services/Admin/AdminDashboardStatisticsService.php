<?php

namespace App\Services\Admin;

use App\Models\Preferences\UserAssessment;
use App\Models\User;
use App\Services\InteractionService;
use App\Services\Preferences\HexadScoringService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

final class AdminDashboardStatisticsService
{
    /** @return array{users:int, activeUsers:int, assessedUsers:int, optedInUsers:int, profiles:array<string,int>, assessmentTotal:int, repeatUsers:int} */
    public function overview(): array
    {
        $since = CarbonImmutable::now(InteractionService::ZONE)->subDays(6)->startOfDay();
        $until = CarbonImmutable::now(InteractionService::ZONE)->addDay()->startOfDay();
        $timezone = config('app.timezone', 'UTC');
        if (!is_string($timezone)) {
            throw new \LogicException('Invalid application timezone.');
        }
        $activeUsers = DB::table('points_log')
            ->whereIn('type', ['task_completed', 'habit_completed', 'milestone_completed', 'goal_completed'])
            ->where('created_at', '>=', $since->setTimezone($timezone)->toDateTimeString())
            ->where('created_at', '<', $until->setTimezone($timezone)->toDateTimeString())
            ->distinct()->count('user_id');

        $profiles = array_fill_keys(UserAssessment::PLAYER_TYPES, 0);
        $seen = [];
        // Latest valid compatible result per account, including tied highest scores.
        $assessments = UserAssessment::query()
            ->whereNotNull('completed_at')
            ->where('scoring_version', HexadScoringService::SCORING_VERSION)
            ->whereNotNull('profile_scores')
            ->orderBy('user_id')->orderByDesc('completed_at')->orderByDesc('id')
            ->cursor();
        foreach ($assessments as $assessment) {
            $scores = $this->validScores($assessment);
            if ($scores === []) {
                continue;
            }
            $seen[$assessment->user_id] = ($seen[$assessment->user_id] ?? 0) + 1;
            if ($seen[$assessment->user_id] > 1) {
                continue;
            }
            $highest = max($scores);
            foreach ($scores as $type => $score) {
                if ($score === $highest) {
                    $profiles[$type]++;
                }
            }
        }

        return [
            'users' => User::count(),
            'activeUsers' => $activeUsers,
            'assessedUsers' => count($seen),
            'optedInUsers' => DB::table('interaction_preferences')->count(),
            'profiles' => $profiles,
            'assessmentTotal' => array_sum($seen),
            'repeatUsers' => count(array_filter($seen, static fn(int $count): bool => $count > 1)),
        ];
    }

    /** @return array<string,int> */
    private function validScores(UserAssessment $assessment): array
    {
        $stored = $assessment->getAttribute('profile_scores');
        if (!is_array($stored) || count($stored) !== count(UserAssessment::PLAYER_TYPES)) {
            return [];
        }
        $scores = [];
        foreach (UserAssessment::PLAYER_TYPES as $type) {
            $score = $stored[$type] ?? null;
            if (!is_int($score) || $score < 2 || $score > 14) {
                return [];
            }
            $scores[$type] = $score;
        }
        return $scores;
    }
}
