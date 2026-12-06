<?php

namespace Tests\Feature;

use App\Models\Localization\Translation;
use App\Models\Preferences\UserAssessment;
use App\Services\LeaderboardService;
use App\Services\Preferences\{AdaptiveFeedbackService, DashboardPersonalizationService, MotivationProfileService};
use App\Services\ProfileService;
use App\Services\TranslationService;
use Tests\Support\AuroraModuleTestCase;

class HexadPersonalizationIntegrationTest extends AuroraModuleTestCase
{
    public function test_three_way_tie_and_manual_override_use_context_specific_presentation(): void
    {
        app()->setLocale('lt');
        foreach (UserAssessment::PLAYER_TYPES as $type) {
            Translation::updateOrCreate(
                ['group' => 'adaptive_feedback', 'key' => $type, 'language_code' => 'lt'],
                ['value' => 'Feedback-' . $type]
            );
        }
        app(TranslationService::class)->flushCache();
        $this->preference(['gamification_level' => 'prominent', 'xp_mode' => 'manual', 'show_streak' => true]);
        app(ProfileService::class)->setParticipation($this->owner, true);
        $dashboard = app(DashboardPersonalizationService::class);
        $feedback = app(AdaptiveFeedbackService::class);
        $community = app(LeaderboardService::class);

        // The owner has only a settings survey initially, not a scored HEXAD profile.
        $this->assertSame([], $dashboard->forUser($this->owner)['types']);
        $this->assertSame('overview', $community->pageData($this->owner, null, null)['tab']);
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 6);
        $dominant = ['philanthropist', 'socializer', 'player'];
        foreach ($dominant as $type) {
            $scores[$type] = 14;
        }
        $assessment = $this->owner->assessments()->create([
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'scoring_version' => 'hexad12-v1',
            'profile_scores' => $scores,
            'dominant_player_types' => $dominant,
            'completed_at' => now(),
        ]);
        app(MotivationProfileService::class)->activate($this->owner, $assessment);
        $layout = $dashboard->forUser($this->owner);
        $this->assertSame($dominant, $layout['types']);
        $this->assertCount(3, $dashboard->cards($this->owner, $layout, [], [], []));
        $notice = $feedback->completion($this->owner, 'task', [])[0];
        $this->assertSame('', $notice['detail']);
        $page = $community->pageData($this->owner, null, null);
        $this->assertSame('overview', $page['tab']);
        $this->assertTrue($page['personalFirst']);

        $settings = $this->owner->preferences()->firstOrFail();
        $settings->player_type_override = 'socializer';
        $settings->save();
        $this->owner->unsetRelation('preferences');
        $this->assertSame(['socializer'], $dashboard->forUser($this->owner)['types']);
        $this->assertSame('Feedback-socializer', $feedback->completion($this->owner, 'task', [])[0]['detail']);
        $this->assertSame('members', $community->pageData($this->owner, null, null)['tab']);
        $this->assertSame('weekly', $community->pageData($this->owner, 'weekly', null)['tab']);
        $this->preference(['gamification_level' => 'subtle']);
        $this->assertSame(['socializer'], $dashboard->forUser($this->owner)['types']);
        $this->assertSame('', $feedback->completion($this->owner, 'task', [])[0]['detail']);
        $this->preference(['gamification_level' => 'hidden']);
        $this->assertSame([], $dashboard->forUser($this->owner)['types']);
        $this->assertSame(['confirmation'], array_column($feedback->completion($this->owner, 'task', []), 'kind'));
        $this->assertSame('overview', $community->pageData($this->owner, null, null)['tab']);
        $this->assertSame($scores, $assessment->fresh()->profile_scores);
        $this->assertSame($dominant, $assessment->fresh()->dominant_player_types);
        $this->assertSame('manual', $this->owner->preferences()->firstOrFail()->xp_mode);
        $this->assertTrue($this->owner->preferences()->firstOrFail()->show_streak);
    }
}
