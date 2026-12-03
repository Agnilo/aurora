<?php

namespace Tests\Feature;

use App\Http\Middleware\RecordInteraction;
use App\Models\User;
use App\Services\InteractionService;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;
use Tests\Support\AuroraModuleTestCase;

final class InteractionStatisticsTest extends AuroraModuleTestCase
{
    public function test_recording_is_opt_in_and_counts_distinct_windows(): void
    {
        $service = app(InteractionService::class);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 12:01', InteractionService::ZONE));
        try {
            $service->record($this->owner, 'goals.index');
            $this->assertDatabaseCount('interaction_buckets', 0);
            $service->setEnabled($this->owner, true);
            $service->record($this->owner, 'goals.index');
            $service->record($this->owner, 'goals.show');
            $service->record($this->owner, 'progress.index');
            $service->record($this->owner, 'profile.privacy');
            $service->record($this->owner, 'admin.users.index');
            $this->travel(15)->minutes();
            $service->record($this->owner, 'goals.index');
            $day = CarbonImmutable::today(InteractionService::ZONE);
            $this->assertSame(['goals' => 2, 'progress' => 1], $service->counts($this->owner, $day, $day));
            $this->assertDatabaseCount('interaction_buckets', 3);
        } finally {
            $this->travelBack();
        }
    }

    public function test_statistics_are_private_and_opt_out_erases_previous_windows(): void
    {
        $service = app(InteractionService::class);
        $other = $this->onboardedUser();
        $day = CarbonImmutable::today(InteractionService::ZONE);
        $service->setEnabled($this->owner, true);
        $service->setEnabled($other, true);
        $service->record($this->owner, 'mascot.edit');
        $service->record($other, 'focus.index');
        $this->assertSame(['mascot' => 1], $service->counts($this->owner, $day, $day));
        $this->assertSame(['focus' => 1], $service->counts($other, $day, $day));
        $service->setEnabled($this->owner, false);
        $service->record($this->owner, 'mascot.edit');
        $this->assertDatabaseMissing('interaction_buckets', ['user_id' => $this->owner->id]);
        $this->assertFalse($service->enabled($this->owner));
        $service->setEnabled($this->owner, true);
        $this->assertSame([], $service->counts($this->owner, $day, $day));
        $this->assertSame(['focus' => 1], $service->counts($other, $day, $day));
    }

    public function test_prune_removes_expired_data_but_retains_ninety_day_window(): void
    {
        $service = app(InteractionService::class);
        $service->setEnabled($this->owner, true);
        $this->travelTo(CarbonImmutable::parse('2026-12-03 12:00', InteractionService::ZONE));
        try {
            $today = CarbonImmutable::today(InteractionService::ZONE);
            foreach ([90, 89] as $days) {
                DB::table('interaction_buckets')->insert([
                    'user_id' => $this->owner->id,
                    'section' => 'goals',
                    'activity_date' => $today->subDays($days)->toDateString(),
                    'bucket' => intdiv($today->subDays($days)->getTimestamp(), 900),
                ]);
            }
            $this->assertSame(['goals' => 1], $service->counts($this->owner, $today->subDays(100), $today));
            $this->assertSame(1, $service->prune());
            $this->assertDatabaseCount('interaction_buckets', 1);
        } finally {
            $this->travelBack();
        }
    }

    public function test_middleware_counts_only_successful_html_navigation(): void
    {
        $service = app(InteractionService::class);
        $service->setEnabled($this->owner, true);
        $middleware = app(RecordInteraction::class);
        foreach ([
            ['GET', 'progress.index', 200, ['Sec-Fetch-Mode' => 'cors']],
            ['GET', 'progress.index', 200, ['X-Requested-With' => 'XMLHttpRequest']],
            ['GET', 'progress.index', 200, ['Sec-Purpose' => 'prefetch']],
            ['GET', 'progress.index', 302, []],
            ['GET', 'progress.index', 404, []],
            ['POST', 'progress.index', 200, []],
            ['GET', 'profile.privacy', 200, []],
        ] as [$method, $name, $status, $headers]) {
            $request = $this->navigation($this->owner, $method, $name, $headers);
            $response = new Response('', $status, ['Content-Type' => 'text/html']);
            $this->assertSame($response, $middleware->handle($request, fn() => $response));
        }
        $this->assertDatabaseCount('interaction_buckets', 0);
        $request = $this->navigation(null, 'GET', 'progress.index');
        $middleware->handle($request, fn() => new Response('', 200, ['Content-Type' => 'text/html']));
        $this->assertDatabaseCount('interaction_buckets', 0);
        $request = $this->navigation($this->owner, 'GET', 'progress.index');
        $middleware->handle($request, fn() => new Response('', 200, ['Content-Type' => 'application/json']));
        $this->assertDatabaseCount('interaction_buckets', 0);
        $middleware->handle($request, fn() => new Response('', 200, ['Content-Type' => 'text/html']));
        $this->assertDatabaseCount('interaction_buckets', 1);
    }

    public function test_privacy_endpoint_updates_only_authenticated_owner(): void
    {
        $other = $this->onboardedUser();
        $service = app(InteractionService::class);
        $url = route('profile.interactions.save', ['locale' => 'lt']);
        $this->post($url, ['enabled' => '1', 'user_id' => $other->id])->assertRedirect(route('profile.privacy', ['locale' => 'lt']));
        $this->assertTrue($service->enabled($this->owner));
        $this->assertFalse($service->enabled($other));
        $service->record($this->owner, 'plans.index');
        $this->post($url, ['enabled' => 'not-valid'])->assertSessionHasErrors('enabled');
        $this->assertTrue($service->enabled($this->owner));
        $this->post($url, ['enabled' => '0'])->assertRedirect(route('profile.privacy', ['locale' => 'lt']));
        $this->assertDatabaseMissing('interaction_buckets', ['user_id' => $this->owner->id]);
    }

    public function test_deleting_account_cascades_statistics(): void
    {
        $service = app(InteractionService::class);
        $service->setEnabled($this->owner, true);
        $service->record($this->owner, 'goals.index');
        $id = $this->owner->id;
        $this->owner->delete();
        $this->assertDatabaseMissing('interaction_preferences', ['user_id' => $id]);
        $this->assertDatabaseMissing('interaction_buckets', ['user_id' => $id]);
    }

    private function navigation(?User $user, string $method, string $name, array $headers = []): Request
    {
        $request = Request::create('/lt/progress?ignored=private', $method);
        $request->headers->set('Accept', 'text/html');
        foreach ($headers as $key => $value) {
            $request->headers->set($key, $value);
        }
        $route = new Route([$method], '/lt/progress', fn() => '');
        $route->name($name);
        $request->setRouteResolver(fn() => $route);
        $request->setUserResolver(fn() => $user);
        return $request;
    }
}
