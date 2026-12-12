<?php

namespace Tests\Feature;

use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Tests\Support\AuroraModuleTestCase;

final class GoogleCalendarSecurityTest extends AuroraModuleTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        config([
            'google-calendar.client_id' => 'test-client',
            'google-calendar.client_secret' => 'test-secret',
            'google-calendar.redirect_uri' => 'http://localhost/lt/oauth/google-calendar/callback',
        ]);
        Http::preventStrayRequests();
    }

    private function connection(int $id): void
    {
        DB::table('google_calendar_connections')->insert([
            'user_id' => $id,
            'calendar_id' => 'calendar-' . $id,
            'refresh_token' => Crypt::encryptString('test-refresh'),
            'auto_sync' => true,
            'sync_habits' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    public function test_manual_expired_token_requires_reconnect_without_losing_preferences(): void
    {
        $this->connection($this->owner->id);
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->post(route('calendar.google.sync', ['locale' => 'lt']))->assertRedirect()
            ->assertSessionHas('google_error', 'calendar.google_reconnect_required');
        $this->assertDatabaseHas('google_calendar_connections', [
            'user_id' => $this->owner->id,
            'refresh_token' => null,
            'auto_sync' => false,
            'auto_sync_status' => 'reconnect',
            'sync_habits' => true,
        ]);
        Http::assertSentCount(1);
    }

    public function test_automatic_expired_token_disables_sync(): void
    {
        $this->connection($this->owner->id);
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->artisan('aurora:google-calendar:sync')->assertExitCode(1);
        $this->assertDatabaseHas('google_calendar_connections', [
            'user_id' => $this->owner->id,
            'refresh_token' => null,
            'auto_sync' => false,
            'auto_sync_status' => 'reconnect',
        ]);
        Http::assertSentCount(1);
    }

    public function test_invalid_callback_state_does_not_call_google(): void
    {
        Http::fake();
        $this->withSession([
            'google_calendar_oauth' => [
                'state' => 'expected',
                'verifier' => 'test-verifier',
                'user_id' => (string) $this->owner->id,
                'locale' => 'lt',
                'expires' => time() + 600,
            ]
        ])->get(route('calendar.google.callback', ['locale' => 'lt', 'state' => 'wrong', 'code' => 'test']))
            ->assertRedirect()->assertSessionHas('google_error', 'calendar.google_invalid_state');
        Http::assertNothingSent();
    }

    public function test_admin_controller_deletion_uses_google_cleanup(): void
    {
        $other = $this->onboardedUser();
        $this->connection($other->id);
        Http::fake(['https://oauth2.googleapis.com/revoke' => Http::response([], 200)]);
        app(UserController::class)->destroy('lt', $other);
        $this->assertDatabaseMissing('users', ['id' => $other->id]);
        $this->assertDatabaseMissing('google_calendar_connections', ['user_id' => $other->id]);
        Http::assertSent(fn($request) => $request->url() === 'https://oauth2.googleapis.com/revoke' && $request['token'] === 'test-refresh');
    }
}
