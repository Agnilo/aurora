<?php

namespace Tests\Feature;

use App\Models\Preferences\UserAssessment;
use App\Services\Preferences\{AdaptiveGamificationService, DashboardPersonalizationService, MotivationProfileService};
use App\Services\ProfileService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class DashboardAdaptationTest extends AuroraModuleTestCase
{
    private function selectPlayerType(string $type): void
    {
        $preference = $this->owner->preferences()->firstOrCreate([]);
        $preference->player_type_override = $type;
        $preference->save();
        $this->owner->unsetRelation('preferences');
    }

    public static function playerTypes(): array
    {
        return [
            'achiever' => ['achiever', 'goals', 'achiever_empty', 'achiever_start', 'plans.index'],
            'free spirit' => ['free_spirit', 'goals', 'freedom_empty', 'free_spirit', 'plans.index'],
            'player' => ['player', 'progress', 'player_description', 'player', 'mascot.edit'],
            'disruptor' => ['disruptor', 'habits', 'disruptor_description', 'disruptor', 'plans.index'],
            'socializer' => ['socializer', 'progress', 'socializer_not_joined', 'socializer', 'leaderboard.index'],
            'philanthropist' => ['philanthropist', 'goals', 'philanthropist_not_joined', 'philanthropist', 'category.show'],
        ];
    }

    #[DataProvider('playerTypes')]
    public function test_each_scored_profile_controls_dashboard_cards_and_layout(string $type, string $panel, string $description, string $focusKey, string $focusRoute): void
    {
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 6);
        $scores[$type] = 14;
        $assessment = $this->owner->assessments()->create([
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'profile_scores' => $scores,
            'scoring_version' => '1.0',
            'completed_at' => now(),
        ]);
        app(MotivationProfileService::class)->activate($this->owner, $assessment);
        $this->preference(['gamification_level' => 'prominent']);
        $this->area->update(['name' => 'Bendruomenė']);
        $levels = $this->owner->categoryLevels()->with('category')->get();
        $service = app(DashboardPersonalizationService::class);
        $layout = $service->forUser($this->owner);
        $this->assertSame([$type], $layout['types']);
        $this->assertSame([$panel], $layout['priority']);
        $this->assertSame($panel, $layout['panels'][$panel === 'progress' ? 1 : 0]);
        $this->assertSame('progress', $layout['panels'][1]);
        $this->assertCount(4, array_unique($layout['panels']));
        $cards = $service->cards($this->owner, $layout, [], $levels, ['habit_total' => 4, 'habit_done' => 1]);
        $this->assertCount(1, $cards);
        $this->assertSame($type, $cards[0]['type']);
        $this->assertSame($description, $cards[0]['description']);
        $this->assertNotEmpty($cards[0]['actions']);
        $focus = app(AdaptiveGamificationService::class)->dashboardFocus($this->owner, [], $levels);
        $this->assertCount(1, $focus);
        $this->assertSame($focusKey, $focus[0]['key']);
        $this->assertSame($focusRoute, $focus[0]['route']);
        if ($type === 'disruptor') {
            $this->assertSame('1 / 4', $cards[0]['value']);
            $this->assertSame(25, $cards[0]['progress']);
        }
        $this->preference(['gamification_level' => 'subtle']);
        $quiet = $service->forUser($this->owner);
        $this->assertSame(['habits', 'progress', 'tasks', 'goals'], $quiet['panels']);
        $this->assertSame([$type], $quiet['types']);
        $this->preference(['gamification_level' => 'hidden']);
        $hidden = $service->forUser($this->owner);
        $this->assertSame([], $hidden['types']);
        $this->assertSame([], $service->cards($this->owner, $hidden, [], $levels, []));
        $this->assertSame([], app(AdaptiveGamificationService::class)->dashboardFocus($this->owner, [], $levels));
    }

    public function test_manual_override_wins_and_tied_panels_are_not_duplicated(): void
    {
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 4);
        $scores['achiever'] = $scores['free_spirit'] = $scores['player'] = 14;
        $this->assertSame([], AdaptiveGamificationService::focusTypes($scores, 'prominent'));
        $layout = DashboardPersonalizationService::layout('prominent', $scores);
        $this->assertCount(3, $layout['types']);
        $this->assertSame(['goals', 'progress'], array_values(array_intersect(['goals', 'progress'], $layout['priority'])));
        $this->assertCount(2, $layout['priority']);
        $this->assertCount(4, $layout['panels']);
        $this->assertSame(['disruptor'], AdaptiveGamificationService::focusTypes($scores, 'subtle', 'disruptor'));
        $this->assertSame([], AdaptiveGamificationService::focusTypes($scores, 'hidden', 'disruptor'));
    }

    #[DataProvider('invalidScores')]
    public function test_invalid_or_ambiguous_scores_do_not_create_recommendations(string $case): void
    {
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 8);
        if ($case === 'missing')
            unset($scores['player']);
        if ($case === 'extra')
            $scores['unknown'] = 8;
        if ($case === 'low')
            $scores['player'] = 1;
        if ($case === 'high')
            $scores['player'] = 15;
        if ($case === 'string')
            $scores['player'] = '14';
        $this->assertSame([], AdaptiveGamificationService::focusTypes($scores, 'prominent'));
        $this->assertSame([], DashboardPersonalizationService::layout('prominent', $scores)['priority']);
    }
    public static function invalidScores(): array
    {
        return array_map(fn($v) => [$v], ['missing', 'extra', 'low', 'high', 'string', 'all tied']);
    }

    public function test_achiever_prioritizes_important_goal_and_free_spirit_favorite(): void
    {
        // Supply the same read-model fields consumed by both dashboard services.
        $goals = collect([
            (object) ['id' => 10, 'title' => 'Nearly done', 'progress' => 90, 'is_important' => false, 'is_favorite' => false],
            (object) ['id' => 11, 'title' => 'Important', 'progress' => 25, 'is_important' => true, 'is_favorite' => false],
            (object) ['id' => 12, 'title' => 'Favorite', 'progress' => 40, 'is_important' => false, 'is_favorite' => true],
            (object) ['id' => 13, 'title' => 'Completed', 'progress' => 100, 'is_important' => true, 'is_favorite' => true],
        ]);
        $service = app(DashboardPersonalizationService::class);
        $this->preference(['gamification_level' => 'prominent']);
        $this->selectPlayerType('achiever');
        $card = $service->cards($this->owner, $service->forUser($this->owner), $goals, [], [])[0];
        $this->assertSame('Important', $card['subject']);
        $this->assertSame(25, $card['progress']);
        $this->assertSame(['goal' => 11], $card['actions'][0]['parameters']);
        $this->assertSame(['goal' => 11], app(AdaptiveGamificationService::class)->dashboardFocus($this->owner, $goals, [])[0]['parameters']);
        $this->selectPlayerType('free_spirit');
        $card = $service->cards($this->owner, $service->forUser($this->owner), $goals, [], [])[0];
        $this->assertSame('Favorite', $card['subject']);
        $this->assertSame(['goal' => 12], $card['actions'][0]['parameters']);
        $this->assertSame(['goal' => 12], app(AdaptiveGamificationService::class)->dashboardFocus($this->owner, $goals, [])[0]['parameters']);
    }

    public function test_community_cards_count_only_participating_users_and_goals(): void
    {
        $profile = app(ProfileService::class);
        $member = $this->onboardedUser();
        $private = $this->onboardedUser();
        $profile->setParticipation($this->owner, true);
        $profile->setParticipation($member, true);
        $this->goal(['is_completed' => true]);
        $this->goal(['is_completed' => true, 'user_id' => $member->id]);
        $this->goal(['is_completed' => true, 'user_id' => $private->id]);
        $service = app(DashboardPersonalizationService::class);
        $this->preference(['gamification_level' => 'prominent']);
        $this->selectPlayerType('philanthropist');
        $card = $service->cards($this->owner, $service->forUser($this->owner), [], [], [])[0];
        $this->assertSame('community_goals', $card['metric']);
        $this->assertSame('2', $card['value']);
        $this->selectPlayerType('socializer');
        $card = $service->cards($this->owner, $service->forUser($this->owner), [], [], [])[0];
        $this->assertSame('community_members', $card['metric']);
        $this->assertSame('2', $card['value']);
    }

    public function test_routine_metrics_are_bounded_and_missing_community_area_is_not_invented(): void
    {
        $service = app(DashboardPersonalizationService::class);
        $this->preference(['gamification_level' => 'prominent']);
        $this->selectPlayerType('disruptor');
        $layout = $service->forUser($this->owner);
        $this->assertSame(100, $service->cards($this->owner, $layout, [], [], ['habit_total' => 3, 'habit_done' => 9])[0]['progress']);
        $this->assertSame(0, $service->cards($this->owner, $layout, [], [], ['habit_total' => 3, 'habit_done' => -1])[0]['progress']);
        $this->assertNull($service->cards($this->owner, $layout, [], [], ['habit_total' => 0])[0]['progress']);
        $this->selectPlayerType('philanthropist');
        $this->assertSame([], app(AdaptiveGamificationService::class)->dashboardFocus($this->owner, [], []));
    }
}
