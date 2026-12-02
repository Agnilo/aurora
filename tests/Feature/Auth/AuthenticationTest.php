<?php
namespace Tests\Feature\Auth;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AuthenticationTest extends TestCase
{
    use RefreshDatabase;
    public function test_login_screen_can_be_rendered(): void
    {
        foreach (['lt', 'en'] as $locale)
            $this->get("/$locale/login")->assertOk();
    }
    public function test_users_can_authenticate_using_the_login_screen(): void
    {
        $user = User::factory()->create();
        $this->post('/lt/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect(route('dashboard', ['locale' => 'lt']));
        $this->assertAuthenticatedAs($user);
    }
    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->create();
        $this->post('/lt/login', ['email' => $user->email, 'password' => 'wrong-password'])->assertSessionHasErrors('email');
        $this->assertGuest();
    }
    public function test_users_can_logout(): void
    {
        $this->actingAs(User::factory()->create())->post('/lt/logout')->assertRedirect('/');
        $this->assertGuest();
    }
}
