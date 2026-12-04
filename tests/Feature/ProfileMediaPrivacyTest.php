<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class ProfileMediaPrivacyTest extends TestCase
{
    use RefreshDatabase;

    private const PNG = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+a0ioAAAAASUVORK5CYII=';

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public');
        Storage::fake('profile-media');
    }

    private function photos(User $user): void
    {
        $details = $user->details;
        $details->avatar = 'avatars/owner.png';
        $details->cover = 'covers/owner.png';
        $details->save();
        $bytes = base64_decode(self::PNG, true);
        Storage::disk('profile-media')->put($details->avatar, $bytes);
        Storage::disk('profile-media')->put($details->cover, $bytes);
    }

    public function test_owner_can_read_own_images_without_joining_community(): void
    {
        $owner = $this->onboardedUser();
        $this->photos($owner);
        $response = $this->actingAs($owner)->get('/lt/profile-media/' . $owner->id . '/avatar')
            ->assertOk()->assertHeader('Content-Type', 'image/png');
        $cache = (string) $response->headers->get('Cache-Control');
        $this->assertStringContainsString('private', $cache);
        $this->assertStringContainsString('no-store', $cache);
        $this->get('/en/profile-media/' . $owner->id . '/cover')->assertOk();
        Storage::disk('public')->assertMissing(['avatars/owner.png', 'covers/owner.png']);
    }

    public function test_avatar_access_requires_both_accounts_to_participate_and_cover_stays_private(): void
    {
        $owner = $this->onboardedUser();
        $viewer = $this->onboardedUser();
        $this->photos($owner);
        $url = '/lt/profile-media/' . $owner->id . '/avatar';
        $this->get($url)->assertRedirect();
        $this->actingAs($viewer)->get($url)->assertNotFound();
        DB::table('community_participants')->insert(['user_id' => $owner->id, 'joined_at' => now()]);
        $this->get($url)->assertNotFound();
        DB::table('community_participants')->insert(['user_id' => $viewer->id, 'joined_at' => now()]);
        $this->get($url)->assertOk();
        $this->get('/lt/profile-media/' . $owner->id . '/cover')->assertNotFound();
        DB::table('community_participants')->where('user_id', $owner->id)->delete();
        $this->get($url)->assertNotFound();
    }

    public function test_migration_dry_run_and_repeated_run_preserve_bytes(): void
    {
        $bytes = base64_decode(self::PNG, true);
        Storage::disk('public')->put('avatars/legacy.png', $bytes);
        $this->artisan('aurora:privacy:move-profile-media', ['--dry-run' => true])->assertSuccessful();
        Storage::disk('public')->assertExists('avatars/legacy.png');
        Storage::disk('profile-media')->assertMissing('avatars/legacy.png');
        $this->artisan('aurora:privacy:move-profile-media')->assertSuccessful();
        Storage::disk('public')->assertMissing('avatars/legacy.png');
        $this->assertSame($bytes, Storage::disk('profile-media')->get('avatars/legacy.png'));
        $this->artisan('aurora:privacy:move-profile-media')->assertSuccessful();
    }

    public function test_migration_does_not_overwrite_conflicting_private_file(): void
    {
        Storage::disk('public')->put('covers/conflict.png', 'old');
        Storage::disk('profile-media')->put('covers/conflict.png', 'different');
        $this->artisan('aurora:privacy:move-profile-media')->assertFailed();
        $this->assertSame('old', Storage::disk('public')->get('covers/conflict.png'));
        $this->assertSame('different', Storage::disk('profile-media')->get('covers/conflict.png'));
    }

    public function test_account_deletion_removes_private_and_legacy_images(): void
    {
        $owner = $this->onboardedUser();
        $this->photos($owner);
        Storage::disk('public')->put('avatars/owner.png', 'legacy');
        $this->actingAs($owner)->delete('/lt/profile', ['password' => 'password'])->assertRedirect('/');
        Storage::disk('profile-media')->assertMissing(['avatars/owner.png', 'covers/owner.png']);
        Storage::disk('public')->assertMissing('avatars/owner.png');
    }
}
