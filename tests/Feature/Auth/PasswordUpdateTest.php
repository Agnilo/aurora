<?php
namespace Tests\Feature\Auth;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;
class PasswordUpdateTest extends TestCase
{
    use RefreshDatabase;
    public function test_password_can_be_updated(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user)->from('/lt/profile/password')->put('/lt/profile/password', ['current_password' => 'password', 'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!'])->assertSessionHasNoErrors()->assertRedirect(route('profile.password.form', ['locale' => 'lt']));
        $this->assertTrue(Hash::check('New-pass123!', $user->refresh()->password));
    }
    public function test_correct_password_must_be_provided_to_update_password(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user)->from('/lt/profile/password')->put('/lt/profile/password', ['current_password' => 'wrong-password', 'password' => 'New-pass123!', 'password_confirmation' => 'New-pass123!'])->assertSessionHasErrors('current_password')->assertRedirect('/lt/profile/password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
    public function test_weak_password_is_rejected(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user)->from('/lt/profile/password')->put('/lt/profile/password', ['current_password' => 'password', 'password' => 'weakpass', 'password_confirmation' => 'weakpass'])->assertSessionHasErrors('password');
        $this->assertTrue(Hash::check('password', $user->refresh()->password));
    }
}
