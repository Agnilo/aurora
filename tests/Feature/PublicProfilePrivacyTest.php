<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicProfilePrivacyTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_mascot_uses_profile_owner_not_viewer_and_is_read_only(): void
    {
        $viewer = $this->onboardedUser();
        $owner = $this->onboardedUser();
        DB::table('community_participants')->insert([
            ['user_id' => $viewer->id, 'joined_at' => now()],
            ['user_id' => $owner->id, 'joined_at' => now()],
        ]);
        $this->partialMock(\App\Services\MascotService::class, function (\Mockery\MockInterface $mock) use ($owner): void {
            $mock->shouldReceive('renderForDisplay')->once()
                ->withArgs(fn($subject, $selection, $pose): bool => $subject instanceof \App\Models\User && $subject->is($owner) && $selection === null && $pose === null)
                ->andReturn(['mode' => 'layered', 'image' => null, 'layers' => ['body' => 'images/mascot/public-profile-owner-test.png']]);
        });
        $url = route('public.show', ['locale' => 'lt', 'user' => $owner->id]);
        $this->actingAs($viewer)->get($url)->assertOk()
            ->assertSee('data-public-mascot', false)
            ->assertSee('images/mascot/public-profile-owner-test.png', false)
            ->assertDontSee('aurora-mascot-edit-indicator', false);
        DB::table('community_participants')->where('user_id', $owner->id)->delete();
        $this->get($url)->assertNotFound();
    }

    public function test_hidden_viewer_does_not_render_public_mascot_panel(): void
    {
        $owner = $this->onboardedUser();
        $owner->preferences()->updateOrCreate(['user_id' => $owner->id], ['gamification_level' => 'hidden']);
        $this->actingAs($owner)->get(route('public.show', ['locale' => 'lt', 'user' => $owner->id]))
            ->assertOk()->assertDontSee('data-public-mascot', false);
    }
    public function test_owner_can_preview_profile_without_community_membership(): void
    {
        $owner = $this->onboardedUser();

        $this->actingAs($owner)->get(route('public.show', ['locale' => 'lt', 'user' => $owner->id]))->assertOk();
    }

    public function test_direct_profile_access_requires_both_accounts_to_participate(): void
    {
        $viewer = $this->onboardedUser();
        $owner = $this->onboardedUser();
        $url = route('public.show', ['locale' => 'lt', 'user' => $owner->id]);
        $this->actingAs($viewer);

        $this->get($url)->assertNotFound();

        DB::table('community_participants')->insert(['user_id' => $viewer->id, 'joined_at' => now()]);
        $this->get($url)->assertNotFound();

        DB::table('community_participants')->insert(['user_id' => $owner->id, 'joined_at' => now()]);
        $this->get($url)->assertOk();
        $this->get(route('public.show', ['locale' => 'en', 'user' => $owner->id]))->assertOk();

        DB::table('community_participants')->where('user_id', $viewer->id)->delete();
        $this->get($url)->assertNotFound();
    }

    public function test_leaving_community_revokes_previously_accessible_profile(): void
    {
        $viewer = $this->onboardedUser();
        $owner = $this->onboardedUser();
        DB::table('community_participants')->insert([
            ['user_id' => $viewer->id, 'joined_at' => now()],
            ['user_id' => $owner->id, 'joined_at' => now()],
        ]);
        $url = route('public.show', ['locale' => 'lt', 'user' => $owner->id]);

        $this->actingAs($viewer)->get($url)->assertOk();
        $this->actingAs($owner)->post(route('profile.privacy.save', ['locale' => 'lt']), ['participate' => '0'])->assertRedirect();
        $this->assertDatabaseMissing('community_participants', ['user_id' => $owner->id]);
        $this->get($url)->assertOk();
        $this->actingAs($viewer)->get($url)->assertNotFound();
    }
}
