<?php

namespace Tests\Feature;

use App\Models\Preferences\UserAssessment;
use App\Services\DashboardService;
use App\Services\Preferences\{MotivationProfileService, StreakVisibilityService};
use Tests\Support\AuroraModuleTestCase;

class DashboardRecommendationScopeTest extends AuroraModuleTestCase
{
    public function test_goal_recommendations_are_not_limited_to_the_three_displayed_goals(): void
    {
        $this->preference(['gamification_level' => 'prominent', 'xp_mode' => 'manual', 'priority_category_ids' => [$this->area->id]]);
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 6);
        $scores['achiever'] = $scores['free_spirit'] = 14;
        $assessment = $this->owner->assessments()->create([
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'scoring_version' => 'hexad12-v1',
            'profile_scores' => $scores,
            'dominant_player_types' => ['free_spirit', 'achiever'],
            'completed_at' => now(),
        ]);
        app(MotivationProfileService::class)->activate($this->owner, $assessment);

        $displayed = [];
        for ($i = 0; $i < 3; $i++) {
            $displayed[] = $this->goal(['title' => 'Important unstarted ' . $i, 'is_important' => true, 'progress' => 0])->id;
        }
        $started = $this->goal(['title' => 'Started outside list', 'progress' => 65]);
        $favorite = $this->goal(['title' => 'Favorite outside list', 'is_favorite' => true, 'progress' => 0]);
        $this->goal(['title' => 'Hidden favorite', 'category_id' => $this->otherArea->id, 'is_important' => true, 'is_favorite' => true, 'progress' => 99]);
        $other = $this->onboardedUser();
        $this->goal(['title' => 'Foreign favorite', 'user_id' => $other->id, 'is_important' => true, 'is_favorite' => true, 'progress' => 99]);
        $this->goal(['title' => 'Completed favorite', 'is_completed' => true, 'is_important' => true, 'is_favorite' => true, 'progress' => 100]);

        $data = app(DashboardService::class)->build($this->owner, [$this->area->id], 'active', null, app(StreakVisibilityService::class));
        $this->assertEqualsCanonicalizing($displayed, $data['activeGoals']->pluck('id')->all());
        $cards = array_column($data['adaptiveCards'], null, 'type');
        $this->assertSame('Started outside list', $cards['achiever']['subject']);
        $this->assertSame(65, $cards['achiever']['progress']);
        $this->assertSame(['goal' => $started->id], $cards['achiever']['actions'][0]['parameters']);
        $this->assertSame('Favorite outside list', $cards['free_spirit']['subject']);
        $this->assertSame(['goal' => $favorite->id], $cards['free_spirit']['actions'][0]['parameters']);
        $this->assertCount(4, $data['adaptiveLayout']['panels']);

        $this->get('/lt/dashboard')->assertOk()
            ->assertSee('Started outside list')->assertSee('Favorite outside list')
            ->assertDontSee('Hidden favorite')->assertDontSee('Foreign favorite');

        $this->preference(['gamification_level' => 'hidden']);
        $hidden = app(DashboardService::class)->build($this->owner, [$this->area->id], 'active', null, app(StreakVisibilityService::class));
        $this->assertSame([], $hidden['adaptiveCards']);
        $this->assertEqualsCanonicalizing($displayed, $hidden['activeGoals']->pluck('id')->all());
    }

    public function test_empty_visible_goals_keep_safe_fallback_actions(): void
    {
        $this->preference(['gamification_level' => 'subtle', 'xp_mode' => 'manual']);
        $settings = $this->owner->preferences()->firstOrFail();
        $settings->player_type_override = 'free_spirit';
        $settings->save();
        $this->owner->unsetRelation('preferences');
        $this->goal(['category_id' => $this->otherArea->id, 'is_favorite' => true]);
        $data = app(DashboardService::class)->build($this->owner, [$this->area->id], 'active', null, app(StreakVisibilityService::class));
        $this->assertCount(0, $data['activeGoals']);
        $this->assertSame('freedom_empty', $data['adaptiveCards'][0]['description']);
        $this->assertNull($data['adaptiveCards'][0]['subject']);
        $this->assertSame('plans.index', $data['adaptiveCards'][0]['actions'][0]['route']);
        $this->assertSame(['habits', 'progress', 'tasks', 'goals'], $data['adaptiveLayout']['panels']);
    }
}
