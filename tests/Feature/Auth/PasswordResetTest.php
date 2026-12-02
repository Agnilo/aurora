<?php
namespace Tests\Feature\Auth;
use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class PasswordResetTest extends TestCase
{
    use RefreshDatabase;
    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $this->get('/lt/forgot-password')->assertOk();
    }
    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/lt/forgot-password', ['email' => $user->email]);
        Notification::assertSentTo($user, ResetPassword::class);
    }
    public function test_reset_password_screen_can_be_rendered(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/lt/forgot-password', ['email' => $user->email]);
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notice);
        $this->get(route('password.reset', ['locale' => 'lt', 'token' => $notice->token, 'email' => $user->email]))->assertOk();
    }
    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->post('/lt/forgot-password', ['email' => $user->email]);
        $notice = Notification::sent($user, ResetPassword::class)->first();
        $this->assertNotNull($notice);
        $this->post('/lt/reset-password', ['token' => $notice->token, 'email' => $user->email, 'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!'])->assertSessionHasNoErrors()->assertRedirect(route('login', ['locale' => 'lt']));
        $this->assertTrue(Hash::check('New-pass123!', $user->refresh()->password));
    }
}
