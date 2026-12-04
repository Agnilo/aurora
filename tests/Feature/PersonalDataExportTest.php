<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

final class PersonalDataExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_export_requires_authentication(): void
    {
        $this->postJson('/lt/profile/privacy/export', ['password' => 'password'])->assertUnauthorized();
    }

    public function test_export_requires_current_password(): void
    {
        $this->actingAs($this->onboardedUser())->postJson('/lt/profile/privacy/export', ['password' => 'wrong'])->assertUnprocessable()->assertJsonValidationErrors('password');
    }

    public function test_export_is_scoped_and_contains_no_credentials(): void
    {
        $owner = $this->onboardedUser();
        $other = $this->onboardedUser();
        $other->forceFill(['name' => 'FOREIGN_EXPORT_MARKER'])->save();
        foreach ([$owner, $other] as $user) {
            DB::table('weekly_reflections')->insert(['user_id' => $user->id, 'week_start' => '2026-11-30', 'factors' => '["progress"]', 'created_at' => now(), 'updated_at' => now()]);
        }
        $owner->forceFill(['remember_token' => 'SECRET_EXPORT_MARKER'])->save();
        $response = $this->actingAs($owner)->postJson('/lt/profile/privacy/export', ['password' => 'password']);
        $response->assertOk()->assertHeader('Content-Disposition', 'attachment; filename="aurora-personal-data.json"')
            ->assertJsonPath('account.email', $owner->email)->assertJsonCount(1, 'weekly_reflections')
            ->assertJsonPath('weekly_reflections.0.user_id', $owner->id)->assertJsonMissingPath('account.password')
            ->assertJsonMissingPath('account.remember_token')->assertJsonMissingPath('sessions');
        $response->assertDontSee('FOREIGN_EXPORT_MARKER')->assertDontSee('SECRET_EXPORT_MARKER');
        $this->assertStringContainsString('no-store', (string) $response->headers->get('Cache-Control'));
    }

    public function test_export_includes_only_own_profile_media(): void
    {
        Storage::fake('profile-media');
        $owner = $this->onboardedUser();
        $other = $this->onboardedUser();
        foreach ([[$owner, 'own'], [$other, 'foreign']] as [$user, $name]) {
            $details = $user->details;
            $details->avatar = 'avatars/' . $name . '.png';
            $details->save();
            Storage::disk('profile-media')->put($details->avatar, $name);
        }
        $this->actingAs($owner)->postJson('/en/profile/privacy/export', ['password' => 'password'])->assertOk()
            ->assertJsonPath('profile_media.avatar.content', base64_encode('own'))
            ->assertJsonPath('profile_media.avatar.available', true)->assertDontSee('avatars/foreign.png');
    }
}
