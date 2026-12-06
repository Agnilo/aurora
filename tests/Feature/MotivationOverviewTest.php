<?php

namespace Tests\Feature;

use App\Models\Preferences\UserAssessment;
use App\Models\User;
use App\Services\Preferences\MotivationOverviewService;
use App\Services\Preferences\MotivationProfileService;
use Tests\Support\AuroraModuleTestCase;

class MotivationOverviewTest extends AuroraModuleTestCase
{
    private function assessment(User $user, int $score, string $version = 'hexad12-v1'): UserAssessment
    {
        return $user->assessments()->create([
            'type' => UserAssessment::TYPE_CHECK_IN,
            'questionnaire_version' => '1.0',
            'locale' => 'lt',
            'profile_scores' => array_fill_keys(UserAssessment::PLAYER_TYPES, $score),
            'scoring_version' => $version,
            'completed_at' => now(),
        ]);
    }

    public function test_active_profile_not_latest_and_comparison_is_version_matched(): void
    {
        $older = $this->assessment($this->owner, 5);
        $active = $this->assessment($this->owner, 9);
        $incompatible = $this->assessment($this->owner, 10, 'another-version');
        app(MotivationProfileService::class)->activate($this->owner, $active);
        $data = app(MotivationOverviewService::class)->pageData($this->owner, $older->id);
        $this->assertSame($active->id, $data['active']->id);
        $this->assertSame($older->id, $data['comparison']->id);
        $this->assertCount(6, $data['rows']);
        $this->assertSame(4, $data['rows'][0]['delta']);
        $this->assertNotContains($incompatible->id, array_map(fn($record) => $record->id, $data['comparisons']));
    }

    public function test_foreign_comparison_is_not_disclosed(): void
    {
        $active = $this->assessment($this->owner, 9);
        app(MotivationProfileService::class)->activate($this->owner, $active);
        $foreign = $this->assessment($this->onboardedUser(), 14);
        $data = app(MotivationOverviewService::class)->pageData($this->owner, $foreign->id);
        $this->assertNull($data['comparison']);
        $this->assertFalse($data['history']->contains('id', $foreign->id));
        $this->assertSame('', $data['chart']['previous']);
    }

    public function test_hidden_mode_has_no_gamification_priorities(): void
    {
        $active = $this->assessment($this->owner, 9);
        app(MotivationProfileService::class)->activate($this->owner, $active);
        $this->preference(['gamification_level' => 'hidden']);
        $data = app(MotivationOverviewService::class)->pageData($this->owner);
        $this->assertSame([], $data['layout']['types']);
        $this->assertCount(6, $data['scores']);
    }

    public function test_history_comparison_link_preserves_selected_reflection_week(): void
    {
        $older = $this->assessment($this->owner, 5);
        $active = $this->assessment($this->owner, 9);
        app(MotivationProfileService::class)->activate($this->owner, $active);
        $week = app(\App\Services\Preferences\WeeklyReflectionService::class)->week(null)->subWeek()->toDateString();
        $this->get(route('progress.motivation', ['locale' => 'lt', 'compare' => 'none', 'week' => $week]))
            ->assertOk()
            ->assertSee(route('progress.motivation', ['locale' => 'lt', 'compare' => $older->id, 'week' => $week]));
    }

    public function test_page_requires_authentication(): void
    {
        auth()->logout();
        $this->get(route('progress.motivation', ['locale' => 'lt']))->assertRedirect();
    }
}
