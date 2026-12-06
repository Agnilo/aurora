<?php

namespace Tests\Feature;

use App\Models\TaskPriority;
use App\Services\Preferences\SurveyPreferencesService;
use Tests\Support\AuroraModuleTestCase;

final class UserPersonalizationSettingsTest extends AuroraModuleTestCase
{
    private const URL = '/lt/profile/personalization';

    private function choices(array $changes = []): array
    {
        return array_replace(['gamification_level' => 'prominent', 'xp_mode' => 'manual', 'show_streak' => 'show', 'priority_mode' => 'none'], $changes);
    }

    public function test_dropdowns_are_available_and_user_can_save_without_a_hexad_profile(): void
    {
        $this->get(self::URL)->assertOk()->assertSee('name="gamification_level"', false)->assertSee('name="xp_mode"', false);
        $other = $this->onboardedUser();
        $before = $other->preferences()->first()?->getAttributes();
        $history = $this->owner->assessments()->get()->toArray();
        $this->post(self::URL, $this->choices(['priority_mode' => 'custom', 'priority_category_ids' => [$this->area->id], 'user_id' => $other->id, 'active_assessment_id' => 99999, 'player_type_override' => 'player']))->assertSessionHasNoErrors()->assertRedirect();
        $resolved = app(SurveyPreferencesService::class)->resolve($this->owner->fresh());
        $this->assertSame('prominent', $resolved['gamification_level']);
        $this->assertSame([$this->area->id], $resolved['priority_category_ids']);
        $this->assertSame($before, $other->preferences()->first()?->getAttributes());
        $this->assertSame($history, $this->owner->assessments()->get()->toArray());
        $this->assertNull($this->owner->preferences()->firstOrFail()->player_type_override);
    }

    public function test_switching_xp_modes_restores_manual_points_and_preserves_completed_tasks(): void
    {
        $this->preference(['xp_mode' => 'manual']);
        $priority = TaskPriority::where('name', 'Medium')->firstOrFail();
        $task = $this->task(['points' => 37, 'manual_points' => 37, 'priority_id' => $priority->id]);
        $habit = $this->habit(['points' => 29, 'manual_points' => 29, 'priority_id' => $priority->id]);
        $done = $this->task(['points' => 63, 'manual_points' => 63, 'completed_at' => now()]);
        $this->post(self::URL, $this->choices(['xp_mode' => 'system']))->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(10, $task->fresh()->points);
        $this->assertEquals(10, $habit->fresh()->points);
        $this->assertEquals(63, $done->fresh()->points);
        $this->post(self::URL, $this->choices())->assertSessionHasNoErrors()->assertRedirect();
        $this->assertEquals(37, $task->fresh()->points);
        $this->assertEquals(29, $habit->fresh()->points);
        $this->assertEquals(63, $done->fresh()->points);
    }

    public function test_invalid_category_choice_does_not_save_other_fields(): void
    {
        $before = $this->owner->preferences()->first()?->getAttributes();
        $this->post(self::URL, $this->choices(['priority_mode' => 'custom']))->assertSessionHasErrors('priority_category_ids');
        $this->assertSame($before, $this->owner->preferences()->first()?->getAttributes());
        $this->post(self::URL, $this->choices(['gamification_level' => 'invalid']))->assertSessionHasErrors('gamification_level');
        $this->assertSame($before, $this->owner->preferences()->first()?->getAttributes());
    }

    public function test_survey_choices_clear_overrides_and_hidden_mode_preserves_streak_choice(): void
    {
        $this->post(self::URL, $this->choices(['gamification_level' => 'hidden']))->assertSessionHasNoErrors();
        $this->assertTrue($this->owner->preferences()->firstOrFail()->show_streak);
        $this->assertFalse(app(SurveyPreferencesService::class)->showStreak($this->owner->fresh()));
        $this->post(self::URL, $this->choices(['gamification_level' => 'survey', 'xp_mode' => 'survey', 'show_streak' => 'survey', 'priority_mode' => 'survey']))->assertSessionHasNoErrors();
        $record = $this->owner->preferences()->firstOrFail();
        $this->assertNull($record->gamification_level);
        $this->assertNull($record->xp_mode);
        $this->assertNull($record->show_streak);
        $this->assertNull($record->priority_category_ids);
    }
}
