<?php

namespace Tests\Feature;

use App\Models\Localization\Language;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

final class LanguageSelectorLayoutTest extends TestCase
{
    use RefreshDatabase;

    private function language(string $code, bool $active): void
    {
        Language::updateOrCreate(['code' => $code], [
            'name' => strtoupper($code),
            'is_active' => $active,
            'is_default' => $code === 'lt',
        ]);
    }

    public function test_two_active_languages_keep_links_and_three_use_dropdown(): void
    {
        $this->language('lt', true);
        $this->language('en', true);
        $this->language('fr', false);
        $this->get('/lt')->assertOk()->assertDontSee('data-aurora-language-switch', false)
            ->assertSee(route('lang.switch', ['locale' => 'en']));
        $this->language('fr', true);
        $this->language('pl', true);
        $this->language('sv', true);
        $this->language('de', false);
        foreach (['/lt', '/lt/login'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-aurora-language-switch', false)
                ->assertSee(route('lang.switch', ['locale' => 'fr']))
                ->assertSee(route('lang.switch', ['locale' => 'sv']))
                ->assertDontSee(route('lang.switch', ['locale' => 'de']));
        }
        $this->language('fr', false);
        $this->language('pl', false);
        $this->language('sv', false);
        $this->get('/lt')->assertOk()->assertDontSee('data-aurora-language-switch', false);
    }

    public function test_admin_and_portal_show_compact_language_selector(): void
    {
        foreach (['lt', 'en', 'fr'] as $code) {
            $this->language($code, true);
        }
        $user = $this->onboardedUser();
        $user->assignRole(Role::firstOrCreate(['name' => 'admin', 'guard_name' => 'web']));
        $this->actingAs($user);
        foreach (['/lt/admin/languages', '/lt/dashboard'] as $path) {
            $this->get($path)->assertOk()->assertSee('data-aurora-language-switch', false)
                ->assertSee(route('lang.switch', ['locale' => 'fr']));
        }
    }
}
