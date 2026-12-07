<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

final class ProfileDataMinimizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_unused_demographic_and_mood_data_is_not_in_schema(): void
    {
        $this->assertFalse(Schema::hasColumn('user_details', 'birthdate'));
        $this->assertFalse(Schema::hasColumn('user_details', 'gender'));
        $this->assertFalse(Schema::hasColumn('user_details', 'mood_default'));
        $this->assertFalse(Schema::hasTable('mood_entries'));
    }

    public function test_profile_form_no_longer_requests_demographics_and_ignores_legacy_input(): void
    {
        $user = $this->onboardedUser();
        $this->actingAs($user)->get('/lt/profile')->assertOk()
            ->assertDontSee('name="birthdate"', false)
            ->assertDontSee('name="gender"', false);

        $this->patch('/lt/profile', [
            'name' => 'Updated profile',
            'email' => $user->email,
            'handle' => 'minimal_profile',
            'description' => 'Description',
            'birthdate' => '2000-01-01',
            'gender' => 'other',
            'mood_default' => 'legacy',
        ])->assertSessionHasNoErrors()->assertRedirect('/lt/profilis');

        $this->assertDatabaseHas('user_details', [
            'user_id' => $user->id,
            'handle' => 'minimal_profile',
            'description' => 'Description',
        ]);
        $this->assertDatabaseHas('users', ['id' => $user->id, 'name' => 'Updated profile']);
    }
}
