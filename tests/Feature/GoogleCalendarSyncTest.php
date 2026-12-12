<?php

namespace Tests\Feature;

use App\Services\GoogleCalendarReconnectRequired;
use App\Services\GoogleCalendarSyncService;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

final class GoogleCalendarSyncTest extends TestCase
{
    private const URL = 'https://www.googleapis.com/calendar/v3/calendars/test-calendar/events';

    protected function setUp(): void
    {
        parent::setUp();
        config(['app.key' => 'test-only-key', 'google-calendar.client_id' => 'client', 'google-calendar.client_secret' => 'secret']);
        Http::preventStrayRequests();
    }

    private function payload(string $title): array
    {
        return ['summary' => $title, 'start' => ['date' => '2026-12-15'], 'end' => ['date' => '2026-12-16']];
    }

    private function remote(string $id, string $key, string $title, bool $owned = true): array
    {
        return $this->payload($title) + [
            'id' => $id,
            'extendedProperties' => [
                'private' => [
                    'auroraOwner' => $owned ? hash_hmac('sha256', 'aurora-calendar-v1|1|test-calendar', 'test-only-key') : 'other-owner',
                    'auroraKey' => $key,
                ]
            ]
        ];
    }

    public function test_reconciles_only_managed_events_and_does_not_duplicate_unchanged_events(): void
    {
        Http::fake(function (Request $request) {
            if ($request->url() === 'https://oauth2.googleapis.com/token') {
                return Http::response(['access_token' => 'access']);
            }
            if ($request->method() === 'GET') {
                return Http::response([
                    'items' => [
                        $this->remote('same', 'task:1', 'Same'),
                        $this->remote('change', 'goal:2', 'Old'),
                        $this->remote('remove', 'task:9', 'Archived'),
                        $this->remote('personal', 'task:9', 'Personal', false),
                    ]
                ]);
            }
            return Http::response([], $request->method() === 'DELETE' ? 204 : 200);
        });
        $result = app(GoogleCalendarSyncService::class)->reconcile('1', 'test-calendar', 'refresh', [
            'task:1' => $this->payload('Same'),
            'goal:2' => $this->payload('New'),
            'milestone:3' => $this->payload('New milestone'),
        ]);
        $this->assertSame(['created' => 1, 'updated' => 1, 'deleted' => 1, 'unchanged' => 1, 'remaining' => 0], $result);
        Http::assertSent(fn(Request $r) => $r->method() === 'PATCH' && $r->url() === self::URL . '/change' && $r['summary'] === 'New');
        Http::assertSent(fn(Request $r) => $r->method() === 'POST' && $r->url() === self::URL && $r['start']['date'] === '2026-12-15' && $r['end']['date'] === '2026-12-16');
        Http::assertSent(fn(Request $r) => $r->method() === 'DELETE' && $r->url() === self::URL . '/remove');
        Http::assertNotSent(fn(Request $r) => str_ends_with($r->url(), '/personal') || str_ends_with($r->url(), '/same'));
        Http::assertSentCount(5);
    }

    public function test_expired_google_authorization_requires_reconnection(): void
    {
        Http::fake(['https://oauth2.googleapis.com/token' => Http::response(['error' => 'invalid_grant'], 400)]);
        $this->expectException(GoogleCalendarReconnectRequired::class);
        app(GoogleCalendarSyncService::class)->reconcile('1', 'test-calendar', 'refresh', []);
    }
}
