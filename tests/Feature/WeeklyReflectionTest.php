<?php

namespace Tests\Feature;

use App\Services\InteractionService;
use App\Services\Preferences\WeeklyReflectionService;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Tests\Support\AuroraModuleTestCase;

class WeeklyReflectionTest extends AuroraModuleTestCase
{
    public function test_week_navigation_and_counts_use_owner_and_period(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-12-03 12:00:00', InteractionService::ZONE));
        try {
            $service = app(InteractionService::class);
            $other = $this->onboardedUser();
            $service->setEnabled($this->owner, true);
            $service->setEnabled($other, true);
            $service->record($this->owner, 'progress.index');
            $service->record($this->owner, 'progress.index');
            $service->record($other, 'mascot.edit');
            $data = app(WeeklyReflectionService::class)->pageData($this->owner, '2026-12-03');
            $this->assertSame('2026-11-30', $data['start']);
            $this->assertSame('2026-12-06', $data['end']);
            $this->assertNull($data['next']);
            $this->assertCount(1, $data['sections']);
            $this->assertSame('progress', $data['sections'][0]['key']);
            $this->assertSame(1, $data['sections'][0]['count']);
            $this->assertEquals(100, $data['sections'][0]['relative']);
            $this->assertSame([], app(WeeklyReflectionService::class)->pageData($this->owner, '2026-11-23')['sections']);
        } finally {
            $this->travelBack();
        }
    }

    public function test_reflection_can_be_saved_updated_and_deleted_without_tracking(): void
    {
        $weekly = app(WeeklyReflectionService::class);
        $week = $weekly->week(null)->toDateString();
        $weekly->save($this->owner, $week, ['progress', 'focus']);
        $this->assertFalse($weekly->pageData($this->owner, $week)['enabled']);
        $this->assertSame(['progress', 'focus'], $weekly->pageData($this->owner, $week)['selected']);
        $weekly->save($this->owner, $week, ['none']);
        $this->assertSame(1, DB::table('weekly_reflections')->where('user_id', $this->owner->id)->count());
        $this->assertSame(['none'], $weekly->pageData($this->owner, $week)['selected']);
        $weekly->delete($this->owner, $week);
        $this->assertFalse($weekly->pageData($this->owner, $week)['saved']);
    }

    public function test_reflections_are_private_and_opt_out_only_removes_interactions(): void
    {
        $weekly = app(WeeklyReflectionService::class);
        $week = $weekly->week(null)->toDateString();
        $other = $this->onboardedUser();
        $weekly->save($other, $week, ['meaning']);
        $this->assertFalse($weekly->pageData($this->owner, $week)['saved']);
        $weekly->save($this->owner, $week, ['routine']);
        $interactions = app(InteractionService::class);
        $interactions->setEnabled($this->owner, true);
        $interactions->record($this->owner, 'progress.index');
        $interactions->setEnabled($this->owner, false);
        $this->assertSame(['routine'], $weekly->pageData($this->owner, $week)['selected']);
        $this->assertSame([], $weekly->pageData($this->owner, $week)['sections']);
        $weekly->delete($this->owner, $week);
        $this->assertSame(['meaning'], $weekly->pageData($other, $week)['selected']);
    }

    public function test_invalid_exclusive_answer_is_rejected(): void
    {
        $weekly = app(WeeklyReflectionService::class);
        $this->expectException(ValidationException::class);
        $weekly->save($this->owner, $weekly->week(null)->toDateString(), ['none', 'progress']);
    }

    public function test_future_week_cannot_be_saved(): void
    {
        $weekly = app(WeeklyReflectionService::class);
        $this->expectException(ValidationException::class);
        $weekly->save($this->owner, $weekly->week(null)->addWeek()->toDateString(), ['focus']);
    }

    public function test_post_requires_authentication_and_valid_answers(): void
    {
        $url = route('progress.motivation.reflection', ['locale' => 'lt']);
        $week = app(WeeklyReflectionService::class)->week(null)->toDateString();
        $this->post($url, ['week' => $week, 'operation' => 'save', 'factors' => ['invalid']])->assertSessionHasErrors('factors.0');
        $this->post($url, ['week' => $week, 'operation' => 'save', 'factors' => ['focus']])->assertRedirect();
        $this->assertDatabaseHas('weekly_reflections', ['user_id' => $this->owner->id, 'week_start' => $week]);
        auth()->logout();
        $this->post($url, ['week' => $week, 'operation' => 'delete'])->assertRedirect();
        $this->assertDatabaseHas('weekly_reflections', ['user_id' => $this->owner->id, 'week_start' => $week]);
    }
}
