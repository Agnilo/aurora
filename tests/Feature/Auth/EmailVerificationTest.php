<?php
namespace Tests\Feature\Auth;
use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;
class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;
    public function test_email_verification_screen_can_be_rendered(): void
    {
        $this->actingAs(User::factory()->unverified()->create())->get('/lt/verify-email')->assertOk();
    }
    public function test_email_can_be_verified(): void
    {
        $user = User::factory()->unverified()->create();
        Event::fake([Verified::class]);
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['locale' => 'lt', 'id' => $user->id, 'hash' => sha1($user->email)]);
        $this->actingAs($user)->get($url)->assertRedirect(route('dashboard', ['locale' => 'lt', 'verified' => 1]));
        Event::assertDispatched(Verified::class);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }
    public function test_email_is_not_verified_with_invalid_hash(): void
    {
        $user = User::factory()->unverified()->create();
        $url = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['locale' => 'lt', 'id' => $user->id, 'hash' => sha1('wrong-email')]);
        $this->actingAs($user)->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
