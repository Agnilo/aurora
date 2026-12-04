<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\AccountDeletionService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class AccountDeletionCleanupTest extends TestCase
{
    use RefreshDatabase;

    public function test_account_deletion_cleans_sessions_tokens_and_profile_assets(): void
    {
        Storage::fake('public');
        Storage::fake('profile-media');
        $user = $this->onboardedUser();
        $other = $this->onboardedUser();
        $this->profileFiles($user, 'avatars/deleted.png', 'covers/deleted.png');
        $this->profileFiles($other, 'avatars/kept.png', 'covers/kept.png');

        foreach ([$user, $other] as $account) {
            DB::table('sessions')->insert([
                'id' => 'cleanup-test-' . $account->id,
                'user_id' => $account->id,
                'payload' => '',
                'last_activity' => now()->timestamp,
            ]);
            DB::table('password_reset_tokens')->insert([
                'email' => $account->email,
                'token' => 'test-only',
                'created_at' => now(),
            ]);
        }

        $this->actingAs($user)->delete('/lt/profile', ['password' => 'wrong-password'])
            ->assertSessionHasErrorsIn('userDeletion', 'password');
        Storage::disk('public')->assertExists('avatars/deleted.png');
        $this->assertDatabaseHas('users', ['id' => $user->id]);

        $this->actingAs($user)->delete('/lt/profile', ['password' => 'password'])
            ->assertSessionHasNoErrors()->assertRedirect('/');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
        $this->assertDatabaseMissing('sessions', ['user_id' => $user->id]);
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $user->email]);
        $this->assertDatabaseMissing('user_details', ['user_id' => $user->id]);
        $this->assertDatabaseHas('sessions', ['user_id' => $other->id]);
        $this->assertDatabaseHas('password_reset_tokens', ['email' => $other->email]);
        Storage::disk('public')->assertMissing(['avatars/deleted.png', 'covers/deleted.png']);
        Storage::disk('public')->assertExists(['avatars/kept.png', 'covers/kept.png']);
        $this->assertDatabaseCount('account_asset_deletions', 0);
    }

    public function test_pending_cleanup_is_idempotent_and_preserves_referenced_assets(): void
    {
        Storage::fake('public');
        Storage::fake('profile-media');
        $user = $this->onboardedUser();
        $this->profileFiles($user, 'avatars/shared.png', 'covers/kept.png');
        Storage::disk('public')->put('avatars/orphan.png', 'test');
        foreach (['avatars/shared.png', 'avatars/orphan.png', 'covers/already-gone.png'] as $path) {
            DB::table('account_asset_deletions')->insert(['path' => $path, 'created_at' => now()]);
        }
        $service = app(AccountDeletionService::class);
        $this->assertSame(0, $service->purgePending());
        $this->assertSame(0, $service->purgePending());
        Storage::disk('public')->assertExists('avatars/shared.png');
        Storage::disk('public')->assertMissing('avatars/orphan.png');
        $this->assertDatabaseCount('account_asset_deletions', 0);
    }

    private function profileFiles(User $user, string $avatar, string $cover): void
    {
        $details = $user->details;
        $details->avatar = $avatar;
        $details->cover = $cover;
        $details->save();
        Storage::disk('public')->put($avatar, 'test');
        Storage::disk('public')->put($cover, 'test');
    }
}
