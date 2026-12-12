<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use RuntimeException;

final class GoogleCalendarService
{
    public const SCOPE = 'https://www.googleapis.com/auth/calendar.app.created';
    private const API = 'https://www.googleapis.com/calendar/v3/calendars';
    private const TOKEN = 'https://oauth2.googleapis.com/token';

    public function configured(): bool
    {
        foreach (['client_id', 'client_secret', 'redirect_uri'] as $key) {
            $value = config('google-calendar.' . $key);
            if (!is_string($value) || trim($value) === '') {
                return false;
            }
        }
        return true;
    }

    private function setting(string $key): string
    {
        $value = config('google-calendar.' . $key);
        if (!is_string($value) || $value === '') {
            throw new RuntimeException('Google Calendar is not configured.');
        }
        return $value;
    }

    public function authorizationUrl(string $state, string $challenge): string
    {
        return 'https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query([
            'client_id' => $this->setting('client_id'),
            'redirect_uri' => $this->setting('redirect_uri'),
            'response_type' => 'code',
            'scope' => self::SCOPE,
            'access_type' => 'offline',
            'prompt' => 'consent',
            'state' => $state,
            'code_challenge' => $challenge,
            'code_challenge_method' => 'S256',
        ], '', '&', PHP_QUERY_RFC3986);
    }

    /** @return array{access_token: string, refresh_token: string} */
    public function exchange(string $code, string $verifier): array
    {
        $response = Http::asForm()->withoutRedirecting()->acceptJson()->connectTimeout(5)->timeout(15)->post(self::TOKEN, [
            'client_id' => $this->setting('client_id'),
            'client_secret' => $this->setting('client_secret'),
            'redirect_uri' => $this->setting('redirect_uri'),
            'grant_type' => 'authorization_code',
            'code' => $code,
            'code_verifier' => $verifier,
        ]);
        $access = $response->json('access_token');
        $refresh = $response->json('refresh_token');
        $scope = $response->json('scope');
        if (
            !$response->successful() || !is_string($access) || $access === ''
            || !is_string($refresh) || $refresh === '' || !is_string($scope)
            || !in_array(self::SCOPE, explode(' ', $scope), true)
        ) {
            throw new RuntimeException('Google Calendar authorization failed.');
        }
        return ['access_token' => $access, 'refresh_token' => $refresh];
    }

    /** Keep an accessible previously created calendar; otherwise create a new secondary calendar. */
    public function calendar(string $accessToken, ?string $previousId): string
    {
        $http = Http::withToken($accessToken)->withoutRedirecting()->acceptJson()->connectTimeout(5)->timeout(15);
        if ($previousId !== null && $previousId !== '') {
            $previous = $http->get(self::API . '/' . rawurlencode($previousId));
            if ($previous->successful()) {
                return $previousId;
            }
            // Never create another calendar for a transient failure or invalid token.
            if (!in_array($previous->status(), [403, 404, 410], true)) {
                throw new RuntimeException('Google Calendar lookup failed.');
            }
            // A 403 can also be quota/permission failure; avoid a duplicate.
            if ($previous->status() === 403) {
                throw new RuntimeException('Previous Google Calendar is not accessible.');
            }
        }
        $response = $http->post(self::API, ['summary' => 'Aurora', 'timeZone' => 'Europe/Vilnius']);
        $id = $response->json('id');
        if (!$response->successful() || !is_string($id) || $id === '' || strlen($id) > 255) {
            throw new RuntimeException('Google Calendar creation failed.');
        }
        return $id;
    }

    public function revoke(string $refreshToken): bool
    {
        $response = Http::asForm()->withoutRedirecting()->connectTimeout(5)->timeout(15)
            ->post('https://oauth2.googleapis.com/revoke', ['token' => $refreshToken]);
        return $response->successful();
    }
}
