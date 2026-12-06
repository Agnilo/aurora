<?php

namespace Tests\Feature;

use App\Models\Localization\Translation;
use App\Models\Preferences\UserAssessment;
use App\Services\Preferences\AdaptiveFeedbackService;
use App\Services\Preferences\MotivationProfileService;
use App\Services\TranslationService;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class AdaptiveFeedbackPolicyTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // Use explicit translations, independent of production catalog customizations.
        foreach (['lt', 'en'] as $locale) {
            $keys = [
                'gamification.task_done' => "$locale task done",
                'gamification.habit_done' => "$locale habit done",
                'gamification.xp_earned' => "$locale +:xp XP",
                'gamification.coins_earned' => "$locale +:coins coins",
                'celebration.task_saved' => "$locale task saved",
                'celebration.habit_saved' => "$locale habit saved",
                'celebration.milestone_title' => "$locale milestone reached",
                'celebration.goal_title' => "$locale goal reached",
                'adaptive_feedback.milestone_completed' => "$locale milestone completed",
                'adaptive_feedback.goal_completed' => "$locale goal reached",
                'celebration.level_title' => "$locale new level",
                'celebration.level_detail' => "$locale reached :level",
                'celebration.badge_title' => "$locale new badge",
            ];
            foreach (UserAssessment::PLAYER_TYPES as $type) {
                $keys['adaptive_feedback.' . $type] = "$locale feedback $type";
            }
            foreach ($keys as $full => $value) {
                [$group, $key] = explode('.', $full, 2);
                Translation::updateOrCreate(['group' => $group, 'key' => $key, 'language_code' => $locale], ['value' => $value]);
            }
        }
        app(TranslationService::class)->flushCache();
    }

    public static function types(): array
    {
        return array_map(static fn(string $type): array => [$type], UserAssessment::PLAYER_TYPES);
    }

    #[DataProvider('types')]
    public function test_each_type_changes_only_prominent_feedback_in_both_languages(string $type): void
    {
        $service = app(AdaptiveFeedbackService::class);
        // The override is intentionally guarded against mass assignment.
        $preference = $this->owner->preferences()->firstOrCreate([]);
        $preference->player_type_override = $type;
        $preference->save();
        $this->owner->unsetRelation('preferences');
        $this->assertSame($type, $this->owner->preferences()->firstOrFail()->player_type_override);
        foreach (['hidden', 'subtle', 'prominent'] as $mode) {
            $this->preference(['gamification_level' => $mode]);
            foreach (['lt', 'en'] as $locale) {
                app()->setLocale($locale);
                foreach (['task', 'habit'] as $activity) {
                    $notices = $service->completion($this->owner, $activity, ['xp' => 10, 'coins' => 1]);
                    if ($mode === 'hidden') {
                        $this->assertSame(['confirmation'], array_column($notices, 'kind'));
                        $this->assertSame("$locale $activity saved", $notices[0]['message']);
                    } else {
                        $this->assertSame(['activity', 'xp', 'coins'], array_column($notices, 'kind'));
                        $this->assertSame($mode === 'prominent' ? "$locale feedback $type" : '', $notices[0]['detail']);
                        $this->assertSame("$locale +10 XP", $notices[1]['message']);
                        $this->assertSame("$locale +1 coins", $notices[2]['message']);
                    }
                }
            }
        }
    }

    public function test_equal_types_and_missing_profile_use_the_b3_policy(): void
    {
        $this->preference(['gamification_level' => 'prominent']);
        $preference = $this->owner->preferences()->firstOrFail();
        $preference->player_type_override = null;
        $preference->save();
        $this->owner->unsetRelation('preferences');
        $this->assertNull($this->owner->preferences()->firstOrFail()->player_type_override);
        app()->setLocale('lt');
        $service = app(AdaptiveFeedbackService::class);
        $this->assertSame('', $service->completion($this->owner, 'task', [])[0]['detail']);
        foreach ([2, 3] as $count) {
            $types = array_slice(UserAssessment::PLAYER_TYPES, 0, $count);
            $scores = array_fill_keys(UserAssessment::PLAYER_TYPES, 6);
            foreach ($types as $type) {
                $scores[$type] = 14;
            }
            $assessment = $this->owner->assessments()->create([
                'type' => UserAssessment::TYPE_ONBOARDING,
                'questionnaire_version' => '1.0',
                'locale' => 'lt',
                'profile_scores' => $scores,
                'scoring_version' => '1.0',
                'completed_at' => now(),
            ]);
            app(MotivationProfileService::class)->activate($this->owner, $assessment);
            $this->owner->unsetRelation('preferences');
            $notice = $service->completion($this->owner, 'task', [])[0];
            $this->assertSame($count === 2 ? implode(' ', array_map(static fn(string $type): string => 'lt feedback ' . $type, $types)) : '', $notice['detail']);
        }
    }

    public function test_achievements_do_not_repeat_titles_and_zero_rewards_have_no_toasts(): void
    {
        $this->preference(['gamification_level' => 'prominent']);
        $service = app(AdaptiveFeedbackService::class);
        foreach (['lt', 'en'] as $locale) {
            app()->setLocale($locale);
            $notices = $service->completion($this->owner, 'task', ['xp' => 0, 'coins' => 0, 'level' => 2, 'badges' => [['name' => 'Test badge', 'description' => 'Test description']]], true, true);
            $this->assertSame(['activity', 'milestone', 'goal', 'level', 'badge'], array_column($notices, 'kind'));
            foreach ([1, 2] as $index) {
                $this->assertSame('', $notices[$index]['detail']);
                $this->assertSame($notices[$index]['title'], $notices[$index]['message']);
            }
            $this->assertSame("$locale reached 2", $notices[3]['detail']);
            $this->assertSame('Test badge', $notices[4]['detail']);
            $this->assertSame('Test description', $notices[4]['description']);
        }
    }

    public function test_repeated_completion_and_undo_do_not_generate_new_completion_notices(): void
    {
        $this->preference(['gamification_level' => 'hidden', 'xp_mode' => 'system']);
        $task = $this->task();
        $habit = $this->habit();
        foreach (['/lt/tasks/' . $task->id . '/toggle-complete', '/lt/habits/' . $habit->id . '/complete'] as $url) {
            $this->postJson($url, ['completed' => true])->assertOk()->assertJsonPath('completion_notice.0.kind', 'confirmation');
            $this->postJson($url, ['completed' => true])->assertOk()->assertJsonPath('completion_notice', null);
            $this->postJson($url, ['completed' => false])->assertOk()->assertJsonPath('completion_notice', null);
            $this->postJson($url, ['completed' => true])->assertOk()->assertJsonPath('completion_notice.0.kind', 'confirmation');
        }
    }
}
