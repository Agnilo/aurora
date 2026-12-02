<?php

namespace Tests\Feature;

use App\Models\Preferences\UserAssessment;
use App\Services\Preferences\{AdaptiveFeedbackService, AdaptiveGamificationService, AssessmentFlowService, CategoryVisibilityService, HexadScoringService, MotivationProfileService, OnboardingAssessmentService, SurveyPreferencesService};
use Database\Seeders\Preferences\OnboardingQuestionSeeder;
use Illuminate\Validation\ValidationException;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class PersonalizationScenariosTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OnboardingQuestionSeeder::class);
    }

    #[DataProvider('surveyOptions')]
    public function test_onboarding_recommendations_for_supported_choices(string $mode, string $xp, string $streak, string $expectedMode, string $expectedXp, bool $expectedStreak): void
    {
        $user = \App\Models\User::factory()->create();
        $answers = ['gamification_level' => $mode, 'priority_categories' => ['none']];
        if ($mode !== 'hidden')
            $answers += ['xp_mode' => $xp, 'show_streak' => $streak];
        $result = app(AssessmentFlowService::class)->completeOnboarding($user, $answers);
        $this->assertNotNull($result->completed_at);
        $settings = app(SurveyPreferencesService::class)->resolve($user->fresh());
        $this->assertSame($expectedMode, $settings['gamification_level']);
        $this->assertSame($expectedXp, $settings['xp_mode']);
        $this->assertSame($expectedStreak, $settings['show_streak']);
        $this->assertSame([], $settings['priority_category_ids']);
    }

    public static function surveyOptions(): array
    {
        $cases = ['hidden' => ['hidden', 'manual', 'show', 'hidden', 'system', false]];
        foreach (['subtle', 'prominent', 'unsure'] as $mode) {
            foreach (['manual', 'system', 'unsure'] as $xp) {
                foreach (['show', 'hide', 'unsure'] as $streak) {
                    $cases["$mode / $xp / $streak"] = [
                        $mode,
                        $xp,
                        $streak,
                        $mode === 'unsure' ? 'subtle' : $mode,
                        $xp === 'manual' ? 'manual' : 'system',
                        $streak !== 'hide',
                    ];
                }
            }
        }
        return $cases;
    }

    #[DataProvider('invalidSurveyOptions')]
    public function test_invalid_onboarding_answers_do_not_create_completed_record(array $patch, string $field): void
    {
        $user = \App\Models\User::factory()->create();
        $answers = array_replace(['gamification_level' => 'subtle', 'priority_categories' => ['none'], 'xp_mode' => 'manual', 'show_streak' => 'show'], $patch);
        try {
            app(AssessmentFlowService::class)->completeOnboarding($user, $answers);
            $this->fail('Invalid survey was accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey($field, $e->errors());
        }
        $this->assertFalse($user->assessments()->whereNotNull('completed_at')->exists());
    }
    public static function invalidSurveyOptions(): array
    {
        return ['mode' => [['gamification_level' => 'invalid'], 'answers.gamification_level'], 'empty categories' => [['priority_categories' => []], 'answers.priority_categories'], 'none with selection' => [['priority_categories' => ['none', 1]], 'answers.priority_categories'], 'duplicate category' => [['priority_categories' => [1, 1]], 'answers.priority_categories'], 'unknown category' => [['priority_categories' => [999999]], 'answers.priority_categories'], 'XP choice' => [['xp_mode' => 'invalid'], 'answers.xp_mode'], 'streak choice' => [['show_streak' => 'invalid'], 'answers.show_streak'], 'unknown question' => [['unexpected' => true], 'answers']];
    }

    public function test_repeated_onboarding_submission_is_idempotent(): void
    {
        $user = \App\Models\User::factory()->create();
        $service = app(AssessmentFlowService::class);
        $answers = ['gamification_level' => 'subtle', 'priority_categories' => [$this->area->id], 'xp_mode' => 'manual', 'show_streak' => 'show'];
        $first = $service->completeOnboarding($user, $answers);
        $second = $service->completeOnboarding($user, $answers);
        $this->assertEquals($first->id, $second->id);
        $this->assertEquals(1, $user->assessments()->count());
        $this->assertSame([$this->area->id], app(CategoryVisibilityService::class)->ids($user->fresh()));
    }

    public function test_category_filter_and_explicit_all_selection(): void
    {
        $this->preference(['priority_category_ids' => [$this->otherArea->id]]);
        $this->assertSame([$this->otherArea->id], app(CategoryVisibilityService::class)->ids($this->owner));
        $this->preference(['priority_category_ids' => []]);
        $this->assertSame([$this->area->id, $this->otherArea->id], app(CategoryVisibilityService::class)->ids($this->owner));
    }

    public function test_motivation_profile_activation_preserves_existing_survey_preferences(): void
    {
        $answers = array_fill_keys(array_keys(HexadScoringService::ITEMS), 4);
        $answers['hexad_a2'] = 7;
        $answers['hexad_a4'] = 7;
        $record = app(AssessmentFlowService::class)->completeMotivation($this->owner, $answers);
        $this->assertSame(['achiever'], $record->dominant_player_types);
        $this->assertEquals(14, $record->profile_scores['achiever']);
        $this->assertEquals($record->id, app(MotivationProfileService::class)->active($this->owner)->id);
        $this->assertSame('manual', app(SurveyPreferencesService::class)->xpMode($this->owner->fresh()));
    }

    public function test_hidden_mode_suppresses_reward_feedback_without_changing_saved_streak_choice(): void
    {
        $this->preference(['gamification_level' => 'hidden', 'show_streak' => true]);
        $notices = app(AdaptiveFeedbackService::class)->completion($this->owner, 'task', ['xp' => 20, 'coins' => 5, 'level' => 2]);
        $this->assertSame(['confirmation'], array_column($notices, 'kind'));
        $this->assertTrue($this->owner->preferences()->firstOrFail()->show_streak);
        $this->assertFalse(app(SurveyPreferencesService::class)->showStreak($this->owner));
    }

    public function test_prominent_and_subtle_return_separate_reward_payloads(): void
    {
        $translations = [
            'lt' => ['xp_earned' => 'Uždirbta +:xp XP', 'coins_earned' => 'Gauta monetų: +:coins'],
            'en' => ['xp_earned' => 'Earned +:xp XP', 'coins_earned' => 'Earned coins: +:coins'],
        ];
        foreach ($translations as $locale => $values) {
            foreach ($values as $key => $value) {
                \App\Models\Localization\Translation::updateOrCreate(
                    ['group' => 'gamification', 'key' => $key, 'language_code' => $locale],
                    ['value' => $value]
                );
            }
        }
        app(\App\Services\TranslationService::class)->flushCache();

        foreach (['subtle', 'prominent'] as $mode) {
            $this->preference(['gamification_level' => $mode]);
            foreach ($translations as $locale => $values) {
                app()->setLocale($locale);
                $notices = app(AdaptiveFeedbackService::class)->completion(
                    $this->owner,
                    'task',
                    ['xp' => 20, 'coins' => 5, 'level' => 2],
                    true,
                    true
                );
                $this->assertSame(['activity', 'xp', 'coins', 'milestone', 'goal', 'level'], array_column($notices, 'kind'));
                $this->assertSame(str_replace(':xp', '20', $values['xp_earned']), $notices[1]['message']);
                $this->assertSame(str_replace(':coins', '5', $values['coins_earned']), $notices[2]['message']);
            }
        }
    }
    public function test_only_active_motivation_assessment_can_be_revised(): void
    {
        $flow = app(AssessmentFlowService::class);
        $answers = array_fill_keys(array_keys(HexadScoringService::ITEMS), 4);
        $old = $flow->completeMotivation($this->owner, $answers);
        $active = $flow->completeMotivation($this->owner, $answers);
        $changed = $answers;
        $changed['hexad_a2'] = 7;
        $changed['hexad_a4'] = 7;
        try {
            app(OnboardingAssessmentService::class)->reviseActive($this->owner, $old->id, $changed);
            $this->fail('Historical assessment was modified.');
        } catch (\Symfony\Component\HttpKernel\Exception\HttpException $e) {
            $this->assertSame(409, $e->getStatusCode());
        }
        app(OnboardingAssessmentService::class)->reviseActive($this->owner, $active->id, $changed);
        $this->assertSame(['achiever'], $active->fresh()->dominant_player_types);
        $this->assertEquals(8, $old->fresh()->profile_scores['achiever']);
        $this->assertEquals(14, $active->fresh()->profile_scores['achiever']);
    }

    public function test_incomplete_hexad_submission_does_not_replace_active_profile(): void
    {
        $flow = app(AssessmentFlowService::class);
        $answers = array_fill_keys(array_keys(HexadScoringService::ITEMS), 4);
        $active = $flow->completeMotivation($this->owner, $answers);
        unset($answers['hexad_a2']);
        try {
            $flow->completeMotivation($this->owner, $answers);
            $this->fail('Incomplete motivation profile accepted.');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('answers.hexad_a2', $e->errors());
        }
        $this->assertEquals($active->id, app(MotivationProfileService::class)->active($this->owner)->id);
        $this->assertSame(2, $this->owner->assessments()->count());
    }
}
