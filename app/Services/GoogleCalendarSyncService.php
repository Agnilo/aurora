<?php

namespace App\Services;

use App\Models\{Goal, Milestone, Task, User};
use Carbon\CarbonImmutable;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GoogleCalendarSyncService
{
    private const API = 'https://www.googleapis.com/calendar/v3/calendars/';
    private const TOKEN = 'https://oauth2.googleapis.com/token';
    private const MAX_WRITES = 20;

    /** @return array<string, array{summary: string, start: array{date: string}, end: array{date: string}}> */
    public function activities(
        User $user,
        bool $includeHabits = false,
        bool $includeTasks = true,
        bool $includeGoals = true,
        bool $includeMilestones = true,
    ): array {
        $events = [];
        // Same date rules as PlanningCalendarService. Export all categories, not UI filters.
        if ($includeTasks) {
            foreach (Task::ownedBy($user)->whereNull('archived_at')->whereNotNull('scheduled_on')->get() as $task) {
                $this->add($events, 'task:' . $task->id, $task->title, $task->scheduled_on?->toDateString());
            }
        }
        if ($includeGoals) {
            foreach (Goal::where('user_id', $user->id)->where(fn($query) => $query->whereNotNull('deadline')->orWhereNotNull('end_date'))->get() as $goal) {
                $this->add($events, 'goal:' . $goal->id, $goal->title, ($goal->deadline ?? $goal->end_date)?->toDateString());
            }
        }
        if ($includeMilestones) {
            foreach (Milestone::whereHas('goal', fn($query) => $query->where('user_id', $user->id))->whereNotNull('deadline')->get() as $milestone) {
                $this->add($events, 'milestone:' . $milestone->id, $milestone->title, $milestone->deadline?->toDateString());
            }
        }
        if ($includeHabits) {
            $events += app(GoogleCalendarHabitSchedule::class)->activities($user);
        }
        return $events;
    }

    /** @param array<string, array{summary: string, start: array{date: string}, end: array{date: string}}> $events */
    private function add(array &$events, string $key, ?string $title, ?string $date): void
    {
        if ($date === null || $title === null || trim($title) === '') {
            return;
        }
        $events[$key] = [
            'summary' => $title,
            'start' => ['date' => $date],
            'end' => ['date' => CarbonImmutable::parse($date, 'Europe/Vilnius')->addDay()->toDateString()],
        ];
    }

    private function setting(string $key): string
    {
        $value = config('google-calendar.' . $key);
        if (!is_string($value) || trim($value) === '') {
            throw new RuntimeException('Calendar configuration missing.');
        }
        return $value;
    }

    private function accessToken(string $refreshToken): string
    {
        $response = Http::asForm()->withoutRedirecting()->acceptJson()->connectTimeout(3)->timeout(5)->post(self::TOKEN, [
            'client_id' => $this->setting('client_id'),
            'client_secret' => $this->setting('client_secret'),
            'grant_type' => 'refresh_token',
            'refresh_token' => $refreshToken,
        ]);
        if (!$response->successful() && $response->json('error') === 'invalid_grant') {
            throw new GoogleCalendarReconnectRequired();
        }
        $token = $response->json('access_token');
        if (!$response->successful() || !is_string($token) || $token === '') {
            throw new RuntimeException('Calendar token refresh failed.');
        }
        return $token;
    }

    /**
     * Only events carrying this installation/user/calendar marker are managed.
     * No Google event data is imported into Aurora. All writes are repeatable.
     * @param array<string, array{summary: string, start: array{date: string}, end: array{date: string}}> $desired
     * @return array{created: int, updated: int, deleted: int, unchanged: int, remaining: int}
     */
    public function reconcile(string $userId, string $calendarId, string $refreshToken, array $desired): array
    {
        $secret = config('app.key');
        if (!is_string($secret) || $secret === '' || $calendarId === '' || $calendarId === 'primary') {
            throw new RuntimeException('Invalid calendar identity.');
        }
        $owner = hash_hmac('sha256', 'aurora-calendar-v1|' . $userId . '|' . $calendarId, $secret);
        $deadline = microtime(true) + 15;
        $http = Http::withToken($this->accessToken($refreshToken))->withoutRedirecting()->acceptJson()->connectTimeout(3)->timeout(5);
        $url = self::API . rawurlencode($calendarId) . '/events';
        $remote = [];
        $page = null;
        $seen = [];
        do {
            if (microtime(true) >= $deadline) {
                throw new RuntimeException('Calendar listing exceeded time budget.');
            }
            $query = [
                'privateExtendedProperty' => 'auroraOwner=' . $owner,
                'showDeleted' => 'false',
                'maxResults' => 2500,
                'fields' => 'nextPageToken,items(id,status,summary,start,end,extendedProperties/private)'
            ];
            if ($page !== null) {
                $query['pageToken'] = $page;
            }
            $response = $http->get($url, $query);
            $items = $response->json('items', []);
            if (!$response->successful() || !is_array($items)) {
                throw new RuntimeException('Calendar listing failed.');
            }
            foreach ($items as $item) {
                if (!is_array($item) || ($item['status'] ?? '') === 'cancelled') {
                    continue;
                }
                $extended = $item['extendedProperties'] ?? null;
                if (!is_array($extended)) {
                    continue;
                }
                $private = $extended['private'] ?? null;
                if (!is_array($private)) {
                    continue;
                }
                $key = $private['auroraKey'] ?? null;
                $id = $item['id'] ?? null;
                if (
                    ($private['auroraOwner'] ?? null) !== $owner || !is_string($key)
                    || !preg_match('/^(?:(?:task|goal|milestone):[0-9]+|habit:[0-9]+:[dw]:[0-9]{4}-[0-9]{2}-[0-9]{2})$/D', $key) || !is_string($id) || $id === ''
                ) {
                    continue;
                }
                $start = $item['start'] ?? null;
                $end = $item['end'] ?? null;
                $summary = $item['summary'] ?? null;
                $startDate = is_array($start) ? ($start['date'] ?? null) : null;
                $endDate = is_array($end) ? ($end['date'] ?? null) : null;
                $remote[$key][$id] = [
                    'summary' => is_string($summary) ? $summary : null,
                    'startDate' => is_string($startDate) ? $startDate : null,
                    'endDate' => is_string($endDate) ? $endDate : null,
                    'hasStartTime' => is_array($start) && isset($start['dateTime']),
                    'hasEndTime' => is_array($end) && isset($end['dateTime']),
                ];
            }
            $page = $response->json('nextPageToken');
            if ($page !== null && (!is_string($page) || $page === '' || isset($seen[$page]))) {
                throw new RuntimeException('Invalid calendar pagination.');
            }
            if ($page !== null) {
                $seen[$page] = true;
            }
        } while ($page !== null);

        // Finish the full read before doing any writes or removals.
        $operations = [];
        $deletions = [];
        $result = ['created' => 0, 'updated' => 0, 'deleted' => 0, 'unchanged' => 0, 'remaining' => 0];
        foreach ($desired as $key => $payload) {
            $existing = $remote[$key] ?? [];
            $id = array_key_first($existing);
            $payload['extendedProperties'] = ['private' => ['auroraOwner' => $owner, 'auroraKey' => $key]];
            if ($id === null) {
                $operations[] = ['created', null, $payload];
            } else {
                $item = $existing[$id];
                if (
                    $item['summary'] !== $payload['summary'] || $item['startDate'] !== $payload['start']['date']
                    || $item['endDate'] !== $payload['end']['date'] || $item['hasStartTime'] || $item['hasEndTime']
                ) {
                    // Clear dateTime if a managed all-day event was changed to a timed event.
                    if ($item['hasStartTime']) {
                        $payload['start']['dateTime'] = null;
                    }
                    if ($item['hasEndTime']) {
                        $payload['end']['dateTime'] = null;
                    }
                    $operations[] = ['updated', $id, $payload];
                } else {
                    $result['unchanged']++;
                }
                unset($existing[$id]);
            }
            // Remove duplicate managed copies; ordinary user-created events never enter this list.
            foreach ($existing as $duplicateId => $_) {
                $deletions[] = ['deleted', $duplicateId, []];
            }
            unset($remote[$key]);
        }
        foreach ($remote as $items) {
            foreach ($items as $id => $_) {
                $deletions[] = ['deleted', $id, []];
            }
        }
        // Clear obsolete managed entries before adding new occurrences.
        return $this->applyOperations($http, $url, $deadline, array_merge($deletions, $operations), $result);
    }

    /**
     * @param list<array{0: 'created'|'updated'|'deleted', 1: int|string|null, 2: array<string, mixed>}> $operations
     * @param array{created: int, updated: int, deleted: int, unchanged: int, remaining: int} $result
     * @return array{created: int, updated: int, deleted: int, unchanged: int, remaining: int}
     */
    private function applyOperations(PendingRequest $http, string $url, float $deadline, array $operations, array $result): array
    {
        $result['remaining'] = count($operations);
        foreach ($operations as [$kind, $id, $payload]) {
            if (microtime(true) >= $deadline || $result['created'] + $result['updated'] + $result['deleted'] >= self::MAX_WRITES) {
                break;
            }
            $target = $url . ($id === null ? '' : '/' . rawurlencode((string) $id));
            // Do not retry POST automatically: after an ambiguous error, list again on the next sync.
            $response = match ($kind) {
                'created' => $http->post($target, $payload),
                'updated' => $http->patch($target, $payload),
                'deleted' => $http->delete($target),
            };
            if (!$response->successful() && !($kind === 'deleted' && in_array($response->status(), [404, 410], true))) {
                throw new RuntimeException('Calendar event write failed.');
            }
            $result[$kind]++;
            $result['remaining']--;
        }
        return $result;
    }
}
