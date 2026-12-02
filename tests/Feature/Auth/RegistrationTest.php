<?php
namespace Tests\Feature\Auth;
use App\Models\Category;
use App\Models\User;
use Database\Seeders\Preferences\OnboardingQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RegistrationTest extends TestCase
{
    use RefreshDatabase;
    protected function setUp(): void
    {
        parent::setUp();
        Category::create(['name' => 'Emocijos', 'color' => '#aabbcc', 'order' => 1]);
        $this->seed(OnboardingQuestionSeeder::class);
    }
    private function completeSurvey(): void
    {
        $this->post('/lt/onboarding', ['answers' => ['gamification_level' => 'subtle', 'xp_mode' => 'manual', 'show_streak' => 'show', 'priority_categories' => ['none']]])->assertRedirect(route('register', ['locale' => 'lt']));
    }
    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/lt/register')->assertRedirect(route('preferences.onboarding.create', ['locale' => 'lt']));
        $this->completeSurvey();
        $this->get('/lt/register')->assertOk();
    }
    public function test_new_users_can_register(): void
    {
        $this->completeSurvey();
        $this->post('/lt/register', ['name' => 'Test User', 'email' => 'test@example.com', 'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!'])->assertRedirect(route('dashboard', ['locale' => 'lt']));
        $this->assertAuthenticated();
        $this->assertTrue(User::where('email', 'test@example.com')->firstOrFail()->assessments()->whereNotNull('completed_at')->exists());
    }
    public function test_registration_requires_onboarding(): void
    {
        $this->postJson('/lt/register', ['name' => 'Test User', 'email' => 'test@example.com', 'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!'])->assertStatus(409);
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'test@example.com']);
    }
}
