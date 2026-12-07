<?php

namespace Tests\Unit;

use App\Models\Preferences\UserAssessment;
use App\Services\Preferences\AdaptiveGamificationService as Policy;
use App\Services\Preferences\DashboardPersonalizationService;
use App\Services\Preferences\HexadScoringService;
use PHPUnit\Framework\TestCase;

class HexadPersonalizationPolicyTest extends TestCase
{
    public function test_every_dominant_subset_in_each_display_mode(): void
    {
        $types = UserAssessment::PLAYER_TYPES;
        for ($mask = 1; $mask < (1 << count($types)); $mask++) {
            $scores = array_fill_keys($types, 6);
            $dominant = [];
            foreach ($types as $index => $type) {
                if (($mask & (1 << $index)) !== 0) {
                    $scores[$type] = 14;
                    $dominant[] = $type;
                }
            }
            foreach (['hidden', 'subtle', 'prominent'] as $mode) {
                $dashboard = $mode !== 'hidden' && count($dominant) <= 3 ? $dominant : [];
                $community = $mode !== 'hidden' && count($dominant) <= 2 ? $dominant : [];
                $feedback = $mode === 'prominent' && count($dominant) <= 2 ? $dominant : [];
                $context = "$mask / $mode";
                $this->assertSame($dashboard, Policy::dashboardTypes($scores, $mode), $context);
                $this->assertSame($community, Policy::communityTypes($scores, $mode), $context);
                $this->assertSame($feedback, Policy::feedbackTypes($scores, $mode), $context);
                $this->assertSame($feedback !== [], Policy::usesTypedFeedback($mode, $dashboard), $context);
                $layout = DashboardPersonalizationService::layout($mode, $scores);
                $this->assertSame($dashboard, $layout['types'], $context);
                $this->assertCount(4, array_unique($layout['panels']), $context);
                $this->assertSame('progress', $layout['panels'][1], $context);
                $expectedMovable = array_values(array_diff(
                    array_unique(array_merge($layout['priority'], ['habits', 'progress', 'tasks', 'goals'])),
                    ['progress']
                ));
                $this->assertSame($expectedMovable, array_values(array_diff($layout['panels'], ['progress'])), $context);
                if ($mode !== 'prominent' || $dashboard === []) {
                    $this->assertSame(['habits', 'progress', 'tasks', 'goals'], $layout['panels'], $context);
                    $this->assertSame([], $layout['priority'], $context);
                }
            }
        }
    }

    public function test_achiever_prioritizes_goals_without_moving_daily_progress(): void
    {
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 6);
        $scores['achiever'] = 14;
        $this->assertSame(['goals', 'progress', 'habits', 'tasks'], DashboardPersonalizationService::layout('prominent', $scores)['panels']);
        $this->assertSame(['habits', 'progress', 'tasks', 'goals'], DashboardPersonalizationService::layout('subtle', $scores)['panels']);
        $this->assertSame(['habits', 'progress', 'tasks', 'goals'], DashboardPersonalizationService::layout('prominent', $scores, 'player')['panels']);
    }

    public function test_missing_invalid_or_manually_overridden_profiles(): void
    {
        $valid = array_fill_keys(UserAssessment::PLAYER_TYPES, 8);
        $valid['achiever'] = 14;
        $invalid = [$valid];
        unset($invalid[0]['player']);
        $invalid[] = [];
        $invalid[] = array_replace($valid, ['player' => '14']);
        $invalid[] = array_replace($valid, ['player' => 15]);
        $invalid[] = array_replace($valid, ['unknown' => 8]);
        foreach ($invalid as $scores) {
            $this->assertSame([], Policy::dashboardTypes($scores, 'prominent'));
            $this->assertSame([], Policy::feedbackTypes($scores, 'prominent'));
            $this->assertSame([], Policy::communityTypes($scores, 'prominent'));
        }
        foreach (UserAssessment::PLAYER_TYPES as $override) {
            $this->assertSame([$override], Policy::dashboardTypes($valid, 'subtle', $override));
            $this->assertSame([$override], Policy::feedbackTypes([], 'prominent', $override));
            $this->assertSame([$override], Policy::communityTypes([], 'subtle', $override));
            $this->assertSame([], Policy::feedbackTypes($valid, 'subtle', $override));
            $this->assertSame([], Policy::dashboardTypes($valid, 'hidden', $override));
            $this->assertSame([], Policy::feedbackTypes($valid, 'hidden', $override));
            $this->assertSame([], Policy::communityTypes($valid, 'hidden', $override));
        }
        $this->assertSame(['achiever'], Policy::dashboardTypes($valid, 'prominent', 'unknown'));
    }

    public function test_all_six_tied_scores_are_preserved_by_scoring(): void
    {
        $answers = array_fill_keys(array_keys(HexadScoringService::ITEMS), 4);
        $result = (new HexadScoringService())->score($answers);
        $this->assertSame(array_fill_keys(UserAssessment::PLAYER_TYPES, 8), $result['profile_scores']);
        $this->assertSame(UserAssessment::PLAYER_TYPES, $result['dominant_player_types']);
        $this->assertSame($answers, $result['normalized_answers']);
        $this->assertSame([], Policy::dashboardTypes($result['profile_scores'], 'prominent'));
    }
}
