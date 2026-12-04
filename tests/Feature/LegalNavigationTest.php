<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LegalNavigationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_auth_pages_link_to_localized_legal_documents(): void
    {
        foreach (['lt', 'en'] as $locale) {
            foreach (['login', 'forgot-password'] as $page) {
                $response = $this->get("/$locale/$page")->assertOk()
                    ->assertSee('class="auth-footer"', false)
                    ->assertSee('class="legal-preview-links"', false);
                foreach (['privacy', 'terms', 'cookies'] as $document) {
                    $response->assertSee(route('legal.show', compact('locale', 'document')));
                }
            }
        }
    }

    public function test_privacy_settings_link_to_all_documents(): void
    {
        $this->actingAs($this->onboardedUser());
        foreach (['lt', 'en'] as $locale) {
            $response = $this->get("/$locale/profile/privacy")->assertOk()
                ->assertSee('id="privacy-legal-title"', false);
            foreach (['privacy', 'terms', 'cookies'] as $document) {
                $response->assertSee(route('legal.show', compact('locale', 'document')));
            }
        }
    }

    public function test_auth_footer_does_not_link_to_unpublished_drafts_in_production(): void
    {
        $previous = $this->app->environment();
        $this->app->instance('env', 'production');
        try {
            $this->get('/lt/login')->assertOk()
                ->assertSee('class="auth-footer"', false)
                ->assertDontSee('class="legal-preview-links"', false);
        } finally {
            $this->app->instance('env', $previous);
        }
    }
}
