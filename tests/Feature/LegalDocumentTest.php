<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LegalDocumentTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_preview_all_documents_in_both_languages(): void
    {
        foreach (['lt', 'en'] as $locale) {
            foreach (['privacy', 'terms', 'cookies'] as $document) {
                $this->get("/$locale/legal/$document")
                    ->assertOk()
                    ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
                    ->assertSee('class="legal-document"', false)
                    ->assertSee(route('legal.show', [
                        'locale' => $locale === 'lt' ? 'en' : 'lt',
                        'document' => $document,
                    ]));
            }
        }
        $this->assertGuest();
    }

    public function test_authenticated_user_can_preview_documents(): void
    {
        $this->actingAs($this->onboardedUser())
            ->get('/lt/legal/privacy')->assertOk();
    }

    public function test_unlisted_document_is_not_exposed(): void
    {
        $this->get('/lt/legal/research')->assertNotFound();
        $this->get('/en/legal/REVIEW')->assertNotFound();
    }

    public function test_drafts_are_not_available_in_production(): void
    {
        $previous = $this->app->environment();
        $this->app->instance('env', 'production');
        try {
            $this->get('/lt/legal/privacy')->assertNotFound();
        } finally {
            $this->app->instance('env', $previous);
        }
    }
}
