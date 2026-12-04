<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

final class PublicProfilePrivacyTest extends TestCase
{
    use RefreshDatabase;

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
