<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InteractionService;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\URL;
use Tests\Support\AuroraModuleTestCase;

final class LocalizedNavigationTest extends AuroraModuleTestCase
{
    public function test_named_links_are_localized_without_changing_technical_endpoints(): void
    {
        $lt = ['locale' => 'lt'];
        $en = ['locale' => 'en'];
        $this->assertSame('/lt/pradzia', route('dashboard', $lt, false));
        $this->assertSame('/en/dashboard', route('dashboard', $en, false));
        $this->assertSame('/lt/planai/tikslai', route('plans.index', $lt, false));
        $this->assertSame('/lt/planai/uzduotys?status=completed', route('plans.index', $lt + ['tab' => 'tasks', 'status' => 'completed'], false));
        $this->assertSame('/lt/planai/iprociai', route('plans.index', $lt + ['tab' => 'habits'], false));
        $this->assertSame('/en/plans?tab=habits', route('plans.index', $en + ['tab' => 'habits'], false));
        $this->assertSame('/lt/profilis/personalizavimas', route('profile.personalization', $lt, false));
        $this->assertSame('/lt/administravimas/vertimai', route('admin.translations.index', $lt, false));
        $this->assertSame('/lt/pranesimai/nuostatos', route('notifications.settings', $lt, false));
        $this->assertSame('/lt/teisine-informacija/privatumas', route('legal.show', $lt + ['document' => 'privacy'], false));
        $this->assertSame('/lt/tasks/12/toggle-complete', route('tasks.toggle-complete', $lt + ['task' => 12], false));
        $this->assertTrue(Route::has('dashboard'));
        $this->assertStringContainsString('/lt/verify-email/', URL::temporarySignedRoute('verification.verify', now()->addMinutes(10), $lt + ['id' => 12, 'hash' => 'hash']));
    }

    public function test_aliases_keep_auth_route_identity_and_model_binding(): void
    {
        $goal = $this->goal(['title' => 'Localized owned goal']);
        $this->get('/lt/pradzia')->assertOk();
        $this->get('/lt/planai/tikslai')->assertOk()->assertSee('Localized owned goal');
        $this->get('/lt/planai/uzduotys?status=all')->assertOk()->assertViewIs('tasks.index');
        $this->get('/lt/planai/iprociai?tab=tasks')->assertOk()->assertViewIs('habits.index');
        $this->get('/lt/tikslai/' . $goal->id)->assertOk();
        $this->get('/lt/dashboard')->assertOk(); // existing bookmark
        $this->get('/en/pradzia')->assertNotFound();
        $this->get('/lt/administravimas')->assertForbidden();
        $this->get('/lt/administravimas/vertimai')->assertForbidden();
        $this->get('/lt/pranesimai/nuostatos')->assertOk();
        $this->get('/lt/teisine-informacija/privatumas')->assertOk();
        $interactions = app(InteractionService::class);
        $interactions->setEnabled($this->owner, true);
        $this->get('/lt/pradzia')->assertOk();
        $this->assertDatabaseHas('interaction_buckets', ['user_id' => $this->owner->id, 'section' => 'dashboard']);
        $this->app['auth']->guard('web')->logout();
        $this->get('/lt/pradzia')->assertRedirect(route('login', ['locale' => 'lt']));
    }

    public function test_language_switch_preserves_plan_tab_filters_and_record(): void
    {
        $base = url('/');
        $this->from($base . '/lt/planai/iprociai?status=archived&week=2026-12-07')
            ->get('/en/lang')->assertRedirect(route('plans.index', ['locale' => 'en', 'tab' => 'habits', 'status' => 'archived', 'week' => '2026-12-07']));
        $this->from($base . '/en/plans?tab=tasks&status=completed')
            ->get('/lt/lang')->assertRedirect(route('plans.index', ['locale' => 'lt', 'tab' => 'tasks', 'status' => 'completed']));
        $goal = $this->goal();
        $this->from($base . '/lt/tikslai/' . $goal->id)->get('/en/lang')
            ->assertRedirect(route('goals.show', ['locale' => 'en', 'goal' => $goal]));
        $this->from('https://external.example/lt/pradzia')->get('/en/lang')->assertRedirect(route('home', ['locale' => 'en']));
    }

    public function test_localized_login_form_and_post_share_the_original_authentication(): void
    {
        $this->app['auth']->guard('web')->logout();
        $this->get('/lt/prisijungimas')->assertOk();
        $this->post('/lt/prisijungimas', ['email' => $this->owner->email, 'password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect(route('dashboard', ['locale' => 'lt']));
        $this->assertAuthenticatedAs($this->owner);
    }

    public function test_new_user_cannot_bypass_onboarding_through_localized_path(): void
    {
        $fresh = User::factory()->create();
        $fresh->forceFill(['email_verified_at' => now()])->save();
        $this->actingAs($fresh)->get('/lt/pradzia')->assertRedirect(route('preferences.onboarding.create', ['locale' => 'lt']));
    }
}
