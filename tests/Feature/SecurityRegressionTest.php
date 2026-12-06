<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\NotificationCenter;
use App\Support\RichText;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\Support\AuroraModuleTestCase;

class SecurityRegressionTest extends AuroraModuleTestCase
{
    public static function adminMutations(): array
    {
        return [
            ['POST', '/lt/admin/translations/import'],
            ['DELETE', '/lt/admin/translations/bulk'],
            ['POST', '/lt/admin/languages'],
            ['POST', '/lt/admin/gamification/badges/bulk'],
            ['POST', '/lt/admin/gamification/mascot-items/bulk'],
            ['PUT', '/lt/admin/gamification/coin-rewards'],
            ['POST', '/lt/admin/gamification/levels'],
            ['POST', '/lt/admin/gamification/streak-rewards'],
            ['POST', '/lt/admin/lookups/tasks/create/priority'],
            ['POST', '/lt/users'],
        ];
    }

    #[DataProvider('adminMutations')]
    public function test_regular_user_cannot_call_admin_mutations(string $method, string $url): void
    {
        $this->json($method, $url, [])->assertForbidden();
    }

    public function test_private_responses_cannot_be_cached_or_framed_cross_origin(): void
    {
        $response = $this->get('/lt/profile')->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');
        $cache = $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cache);
        $this->assertStringContainsString('no-store', $cache);
    }

    public function test_foreign_notification_cannot_be_opened_or_dismissed(): void
    {
        $other = $this->onboardedUser();
        app(NotificationCenter::class)->publish($other, 'system', 'security-private-notice');
        $notice = $other->notifications()->where('type', 'system')->firstOrFail();
        $this->postJson('/lt/notifications/' . $notice->id . '/open')->assertNotFound();
        $this->postJson('/lt/notifications/' . $notice->id . '/dismiss')->assertNotFound();
        $this->assertNull($notice->fresh()->read_at);
        $this->assertNull($notice->fresh()->dismissed_at);
    }

    public function test_foreign_assessment_cannot_be_read(): void
    {
        $other = $this->onboardedUser();
        $assessment = $other->assessments()->firstOrFail();
        $this->getJson('/lt/onboarding/result/' . $assessment->id)->assertNotFound();
    }

    public function test_focus_cannot_start_on_foreign_task(): void
    {
        $foreign = $this->task(['user_id' => $this->onboardedUser()->id]);
        $this->postJson('/lt/focus/action', ['action' => 'start', 'mode' => 'work', 'task_id' => $foreign->id])
            ->assertUnprocessable()->assertJsonValidationErrors('task_id');
        $this->assertDatabaseMissing('focus_sessions', ['user_id' => $this->owner->id, 'task_id' => $foreign->id]);
    }

    public function test_avatar_rejects_non_image_and_svg(): void
    {
        Storage::fake('public');
        Storage::fake('profile-media');
        foreach ([
            UploadedFile::fake()->createWithContent('avatar.php', '<?php echo "invalid image";'),
            UploadedFile::fake()->createWithContent('avatar.svg', '<svg xmlns="http://www.w3.org/2000/svg" width="10" height="10"><rect width="10" height="10"/></svg>'),
        ] as $file) {
            $this->postJson('/lt/profile/avatar', ['avatar' => $file])
                ->assertUnprocessable()->assertJsonValidationErrors('avatar');
        }
        $this->assertEmpty(Storage::disk('profile-media')->allFiles('avatars'));
        $this->assertNull($this->owner->fresh()->details->avatar);
    }

    public function test_login_throttle_blocks_correct_password_after_five_failures(): void
    {
        Auth::logout();
        $user = User::factory()->create(['password' => 'AuroraSecurity2026!']);
        $key = strtolower($user->email) . '|127.0.0.1';
        RateLimiter::clear($key);
        try {
            for ($i = 0; $i < 5; $i++) {
                $this->postJson('/lt/login', ['email' => $user->email, 'password' => 'wrong-password'])
                    ->assertUnprocessable()->assertJsonValidationErrors('email');
            }
            $this->postJson('/lt/login', ['email' => $user->email, 'password' => 'AuroraSecurity2026!'])
                ->assertUnprocessable()->assertJsonValidationErrors('email');
            $this->assertGuest();
        } finally {
            RateLimiter::clear($key);
        }
    }

    public function test_rich_text_does_not_render_active_markup_or_unsafe_links(): void
    {
        $raw = '<img src=x onerror=alert(1)>';
        $this->assertStringNotContainsString('<img', RichText::render($raw));
        $value = RichText::PREFIX . json_encode([
            ['script', [], ['blocked']],
            ['a', ['href' => 'javascript:alert(1)'], ['unsafe']],
            ['a', ['href' => 'https://example.com', 'onclick' => 'alert(1)'], ['safe']],
        ], JSON_THROW_ON_ERROR);
        $html = RichText::render($value);
        $this->assertStringNotContainsString('<script', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('onclick=', $html);
        $this->assertStringContainsString('href="https://example.com"', $html);
        $this->assertStringContainsString('rel="noopener noreferrer nofollow"', $html);
    }
}
