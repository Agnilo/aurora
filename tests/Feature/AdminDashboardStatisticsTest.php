<?php

namespace Tests\Feature;

use App\Models\Preferences\UserAssessment;
use App\Models\Preferences\UserPreference;
use App\Models\User;
use App\Services\Admin\AdminDashboardStatisticsService;
use App\Services\Admin\AdminPersonalizationStatisticsService;
use App\Services\Preferences\SurveyPreferencesService;
use App\Services\InteractionService;
use App\Services\Preferences\HexadScoringService;
use Tests\Support\AuroraModuleTestCase;

class AdminDashboardStatisticsTest extends AuroraModuleTestCase
{
    public function test_latest_valid_hexad_result_counts_tied_types_without_duplicate_users(): void
    {
        $service = app(AdminDashboardStatisticsService::class);
        $before = $service->overview();
        $user = User::factory()->create();
        $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 4);
        $attributes = [
            'user_id' => $user->id,
            'type' => UserAssessment::TYPE_CHECK_IN,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'scoring_version' => HexadScoringService::SCORING_VERSION,
        ];
        UserAssessment::create($attributes + ['completed_at' => now()->subDays(2), 'profile_scores' => array_replace($scores, ['achiever' => 14])]);
        UserAssessment::create($attributes + ['completed_at' => now()->subDay(), 'profile_scores' => array_replace($scores, ['player' => 12, 'socializer' => 12])]);
        UserAssessment::create($attributes + ['completed_at' => now(), 'profile_scores' => ['player' => 99]]);
        app(InteractionService::class)->setEnabled($user, true);

        $after = $service->overview();
        $this->assertSame($before['users'] + 1, $after['users']);
        $this->assertSame($before['assessedUsers'] + 1, $after['assessedUsers']);
        $this->assertSame($before['assessmentTotal'] + 2, $after['assessmentTotal']);
        $this->assertSame($before['repeatUsers'] + 1, $after['repeatUsers']);
        $this->assertSame($before['optedInUsers'] + 1, $after['optedInUsers']);
        $this->assertSame($before['activeUsers'], $after['activeUsers']);
        foreach (UserAssessment::PLAYER_TYPES as $type) {
            $this->assertSame($before['profiles'][$type] + (in_array($type, ['player', 'socializer'], true) ? 1 : 0), $after['profiles'][$type]);
        }
    }

    public function test_personalization_counts_inherited_and_overridden_preferences_without_unfinished_accounts(): void
    {
        $service = app(AdminPersonalizationStatisticsService::class);
        $before = $service->overview();
        $user = User::factory()->create();
        User::factory()->create(); // An account without completed onboarding must not count.
        $attributes = [
            'user_id' => $user->id,
            'type' => UserAssessment::TYPE_ONBOARDING,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
        ];
        UserAssessment::create($attributes + [
            'completed_at' => now()->subDays(2),
            'recommended_preferences' => ['gamification_level' => 'hidden', 'xp_mode' => 'manual', 'priority_category_ids' => []],
        ]);
        $survey = UserAssessment::create($attributes + [
            'completed_at' => now()->subDay(),
            'recommended_preferences' => ['gamification_level' => 'prominent', 'xp_mode' => 'system', 'priority_category_ids' => [$this->area->id, $this->area->id]],
        ]);
        UserPreference::updateOrCreate(['user_id' => $user->id], ['gamification_level' => 'subtle']);
        $resolver = app(SurveyPreferencesService::class);
        $this->assertSame($resolver->resolve($user), $resolver->resolveWithSurvey($user, $survey->effectiveSurveyPreferences()));
        $after = $service->overview();
        $this->assertSame($before['users'] + 1, $after['users']);
        $this->assertSame($before['gamification']['subtle'] + 1, $after['gamification']['subtle']);
        $this->assertSame($before['gamification']['prominent'], $after['gamification']['prominent']);
        $this->assertSame($before['xp']['system'] + 1, $after['xp']['system']);
        $this->assertSame($before['allCategories'], $after['allCategories']);
        $this->assertSame($before['customCategories'] + 1, $after['customCategories']);
        $expected = $before['categories'];
        foreach ($expected as &$row) {
            if ($row['name'] === $this->area->translatedName()) {
                $row['count']++;
            }
        }
        unset($row);
        $this->assertSame($expected, $after['categories']);
    }
}
