<?php

namespace Tests\Feature\Auth;

use App\Models\Category;
use App\Models\User;
use App\Services\LegalRegistrationService;
use Database\Seeders\Preferences\OnboardingQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

final class LegalRegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config(['legal.registration_preview' => true]);
        Category::create(['name' => 'Emocijos', 'color' => '#aabbcc', 'order' => 1]);
        $this->seed(OnboardingQuestionSeeder::class);
        $this->post('/lt/onboarding', ['answers' => ['gamification_level' => 'subtle', 'xp_mode' => 'manual', 'show_streak' => 'show', 'priority_categories' => ['none']]])
            ->assertRedirect(route('register', ['locale' => 'lt']));
    }

    /** @return array<string, string> */
    private function payload(): array
    {
        return [
            'name' => 'Test User', 'email' => 'legal@example.com',
            'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!',
            'terms_accepted' => '1', 'privacy_acknowledged' => '1',
            'legal_version' => app(LegalRegistrationService::class)->snapshot('lt')['version'],
        ];
    }

    public function test_preview_form_has_unchecked_confirmations_and_current_version(): void
    {
        $this->get('/lt/register')->assertOk()
            ->assertSee('name="terms_accepted"', false)
            ->assertSee('name="privacy_acknowledged"', false)
            ->assertSee($this->payload()['legal_version']);
    }

    public function test_missing_acknowledgements_are_rejected(): void
    {
        $payload = $this->payload();
        unset($payload['terms_accepted'], $payload['privacy_acknowledged']);
        $this->postJson('/lt/register', $payload)->assertUnprocessable()
            ->assertJsonValidationErrors(['terms_accepted', 'privacy_acknowledged']);
        $this->assertDatabaseMissing('users', ['email' => 'legal@example.com']);
        $this->assertDatabaseCount('user_legal_confirmations', 0);
    }

    public function test_stale_document_version_is_rejected(): void
    {
        $payload = $this->payload();
        $payload['legal_version'] = str_repeat('0', 64);
        $this->postJson('/lt/register', $payload)->assertUnprocessable()->assertJsonValidationErrors('legal_version');
        $this->assertDatabaseMissing('users', ['email' => 'legal@example.com']);
    }

    public function test_confirmations_preserve_document_snapshot_and_are_deleted_with_account(): void
    {
        $payload = $this->payload();
        $this->postJson('/lt/register', $payload)->assertOk();
        $user = User::where('email', 'legal@example.com')->firstOrFail();
        $snapshot = app(LegalRegistrationService::class)->snapshot('lt');
        $this->assertDatabaseHas('legal_document_versions', [
            'version' => $snapshot['version'], 'locale' => 'lt',
            'terms_markdown' => $snapshot['terms'], 'privacy_markdown' => $snapshot['privacy'],
        ]);
        $this->assertDatabaseHas('user_legal_confirmations', ['user_id' => $user->id, 'is_preview' => true]);
        $user->delete();
        $this->assertDatabaseCount('user_legal_confirmations', 0);
        $this->assertDatabaseCount('legal_document_versions', 1);
    }
}
