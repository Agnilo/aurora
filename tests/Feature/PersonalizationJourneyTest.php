<?php

namespace Tests\Feature;

use App\Models\Localization\Translation;
use App\Models\PointsLog;
use App\Models\Preferences\UserAssessment;
use App\Models\TaskPriority;
use App\Services\InteractionService;
use App\Services\Preferences\{HexadScoringService, MotivationProfileService, SurveyPreferencesService, WeeklyReflectionService};
use App\Services\TranslationService;
use Database\Seeders\Preferences\OnboardingQuestionSeeder;
use Tests\Support\AuroraModuleTestCase;

final class PersonalizationJourneyTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(OnboardingQuestionSeeder::class);
        foreach (['achiever', 'player'] as $type) {
            Translation::updateOrCreate(
                ['group' => 'adaptive_feedback', 'key' => $type, 'language_code' => 'lt'],
                ['value' => 'Test feedback ' . $type]
            );
        }
        app(TranslationService::class)->flushCache();
    }

    private function saveChoices(string $mode, string $xp = 'manual'): void
    {
        $this->post('/lt/profile/personalization', [
            'gamification_level' => $mode,
            'xp_mode' => $xp,
            'show_streak' => 'show',
            'priority_mode' => 'custom',
            'priority_category_ids' => [$this->area->id],
        ])->assertSessionHasNoErrors()->assertRedirect();
    }

    private function completeProfile(string $type): UserAssessment
    {
        $answers = [];
        foreach (HexadScoringService::ITEMS as $code => $dimension) {
            $answers[$code] = $dimension === $type ? 7 : 3;
        }
        $this->post('/lt/motivation', ['answers' => $answers])
            ->assertSessionHasNoErrors()->assertRedirect();
        $profile = app(MotivationProfileService::class)->active($this->owner->fresh());
        $this->assertNotNull($profile);
        $this->assertSame([$type], $profile->dominant_player_types);
        $this->assertCount(12, $profile->answers()->get());
        return $profile;
    }

    public function test_preferences_profile_rewards_and_reflection_stay_consistent_across_changes(): void
    {
        $priority = TaskPriority::where('name', 'Medium')->firstOrFail();
        $task = $this->task(['points' => 37, 'manual_points' => 37, 'priority_id' => $priority->id]);
        $open = $this->task(['points' => 29, 'manual_points' => 29, 'priority_id' => $priority->id]);
        $goal = $this->goal(['title' => 'Journey visible goal', 'progress' => 40]);
        $this->goal(['title' => 'Journey excluded goal', 'category_id' => $this->otherArea->id, 'progress' => 90, 'is_important' => true]);
        $this->saveChoices('prominent', 'system');
        $this->assertEquals(10, $task->fresh()->points);
        $first = $this->completeProfile('achiever');
        $firstAnswers = $first->answers()->orderBy('id')->get()->toArray();
        $this->get('/lt/dashboard')->assertOk()
            ->assertViewHas('adaptiveLayout', fn(array $layout): bool => $layout['types'] === ['achiever'] && $layout['panels'][0] === 'goals')
            ->assertViewHas('adaptiveCards', fn(array $cards): bool => ($cards[0]['subject'] ?? null) === $goal->title)
            ->assertDontSee('Journey excluded goal');
        $this->postJson('/lt/tasks/' . $task->id . '/toggle-complete', ['completed' => true])->assertOk()
            ->assertJsonPath('completion_notice.0.kind', 'activity')
            ->assertJsonPath('completion_notice.0.detail', 'Test feedback achiever');
        $log = PointsLog::where('task_id', $task->id)->where('type', 'task_completed')->firstOrFail();
        $this->assertEquals(10, $log->amount);
        $game = $this->owner->gameDetails()->firstOrFail();
        $balance = [(int) $game->xp, (int) $game->coins, (int) $game->level];

        $this->saveChoices('hidden');
        $this->assertEquals(29, $open->fresh()->points);
        $this->assertEquals(10, $task->fresh()->points);
        $this->get('/lt/dashboard')->assertOk()->assertViewHas('adaptiveCards', []);
        $this->assertFalse(app(SurveyPreferencesService::class)->showStreak($this->owner->fresh()));
        $this->assertTrue($this->owner->preferences()->firstOrFail()->show_streak);
        $this->assertSame($balance, [(int) $game->fresh()->xp, (int) $game->fresh()->coins, (int) $game->fresh()->level]);
        $this->assertEquals(10, $log->fresh()->amount);

        $second = $this->completeProfile('player');
        $this->assertNotSame($first->id, $second->id);
        $this->assertSame($firstAnswers, $first->answers()->orderBy('id')->get()->toArray());
        $this->assertEquals(14, $first->fresh()->profile_scores['achiever']);
        $resolved = app(SurveyPreferencesService::class)->resolve($this->owner->fresh());
        $this->assertSame('hidden', $resolved['gamification_level']);
        $this->assertSame('manual', $resolved['xp_mode']);
        $this->assertSame([$this->area->id], $resolved['priority_category_ids']);
        $this->saveChoices('subtle');
        $this->get('/lt/dashboard')->assertOk()
            ->assertViewHas('adaptiveLayout', fn(array $layout): bool => $layout['types'] === ['player'] && $layout['panels'] === ['habits', 'progress', 'tasks', 'goals']);
        $week = app(WeeklyReflectionService::class)->week(null)->toDateString();
        $url = '/lt/progress/motivation?' . http_build_query(['week' => $week, 'compare' => $first->id]);
        $this->get($url)->assertOk()->assertViewHas('comparison', fn($record): bool => $record?->id === $first->id)
            ->assertViewHas('weeklyRecommendations', fn(array $data): bool => $data['source'] === 'profile' && array_column($data['cards'], 'factor') === ['mascot']);
        $this->post('/lt/progress/motivation/reflection', ['week' => $week, 'operation' => 'save', 'factors' => ['focus'], 'compare' => (string) $first->id])
            ->assertSessionHasNoErrors()->assertRedirect();
        $this->get($url)->assertOk()
            ->assertViewHas('weeklyRecommendations', fn(array $data): bool => $data['source'] === 'reflection' && array_column($data['cards'], 'factor') === ['focus']);
        $this->assertSame($balance, [(int) $game->fresh()->xp, (int) $game->fresh()->coins, (int) $game->fresh()->level]);
        $this->assertEquals(10, $log->fresh()->amount);
        $this->assertSame($second->id, app(MotivationProfileService::class)->active($this->owner->fresh())?->id);
    }

    public function test_reflection_and_tracking_are_independent_of_other_users_and_profile_recommendations(): void
    {
        $this->saveChoices('prominent');
        $profile = $this->completeProfile('player');
        $weekly = app(WeeklyReflectionService::class);
        $week = $weekly->week(null)->toDateString();
        $other = $this->onboardedUser();
        $interactions = app(InteractionService::class);
        $interactions->setEnabled($this->owner, true);
        $interactions->setEnabled($other, true);
        $interactions->record($this->owner, 'progress.index');
        $interactions->record($this->owner, 'progress.index');
        $interactions->record($other, 'mascot.edit');
        $weekly->save($other, $week, ['meaning']);
        $url = '/lt/progress/motivation?' . http_build_query(['week' => $week, 'compare' => 'none']);
        $this->get($url)->assertOk()
            ->assertViewHas('weekly', fn(array $data): bool => $data['selected'] === [] && array_column($data['sections'], 'key') === ['progress'] && $data['sections'][0]['count'] === 1)
            ->assertViewHas('weeklyRecommendations', fn(array $data): bool => $data['source'] === 'profile' && array_column($data['cards'], 'factor') === ['mascot'] && $data['cards'][0]['count'] === null);
        $this->post('/lt/progress/motivation/reflection', ['week' => $week, 'operation' => 'save', 'factors' => ['none']])->assertSessionHasNoErrors()->assertRedirect();
        $interactions->setEnabled($this->owner, false);
        $this->get($url)->assertOk()
            ->assertViewHas('weekly', fn(array $data): bool => !$data['enabled'] && $data['sections'] === [] && $data['selected'] === ['none'])
            ->assertViewHas('weeklyRecommendations', ['source' => 'none', 'cards' => []]);
        $this->assertSame(['meaning'], $weekly->pageData($other, $week)['selected']);
        $this->assertSame($profile->id, app(MotivationProfileService::class)->active($this->owner->fresh())?->id);
    }
}
