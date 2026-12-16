<?php

namespace App\Http\Controllers;

use App\Services\GoogleCalendarService;
use App\Services\GoogleCalendarSyncService;
use App\Services\GoogleCalendarReconnectRequired;
use App\Support\AuthenticatedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

final class GoogleCalendarController extends Controller
{
    private const SESSION_KEY = 'google_calendar_oauth';

    private function page(string $locale): RedirectResponse
    {
        return redirect()->route('calendar.google.index', ['locale' => $locale]);
    }

    /** @param \Closure(): RedirectResponse $callback */
    private function withLock(string $key, \Closure $callback): RedirectResponse
    {
        $lock = Cache::lock($key, 120);
        $lock->block(3);
        try {
            return $callback();
        } finally {
            $lock->release();
        }
    }

    public function index(Request $request, string $locale, GoogleCalendarService $google): Response
    {
        $user = AuthenticatedUser::get($request);
        $connection = DB::table('google_calendar_connections')->where('user_id', $user->id)
            ->first(['auto_sync', 'auto_sync_status', 'auto_sync_at', 'refresh_token', 'sync_habits', 'sync_tasks', 'sync_goals', 'sync_milestones']);
        $connected = $connection !== null && is_string($connection->refresh_token);
        $automatic = $connected && (bool) $connection->auto_sync;
        $autoStatus = $connection->auto_sync_status ?? null;
        $autoAt = $connection->auto_sync_at ?? null;
        $syncHabits = $connected && (bool) $connection->sync_habits;
        $syncTypes = [
            'tasks' => $connected && (bool) $connection->sync_tasks,
            'goals' => $connected && (bool) $connection->sync_goals,
            'milestones' => $connected && (bool) $connection->sync_milestones,
        ];
        $configured = $google->configured();
        $this->publishToasts($request);
        return response()->view('calendar.google', compact('connected', 'configured', 'locale', 'automatic', 'autoStatus', 'autoAt', 'syncHabits', 'syncTypes'))
            ->header('Cache-Control', 'private, no-store');
    }

    /** Bridge Google-specific flash keys to the shared Aurora toast renderer. */
    private function publishToasts(Request $request): void
    {
        $session = $request->session();
        $status = $session->get('google_status');
        $error = $session->get('google_error');
        $result = $session->get('google_sync_result');

        if (is_string($status)) {
            $session->now('success', t($status));
        }
        if (is_string($error)) {
            $session->now('error', t($error));
        }
        if (is_array($result) && !is_string($error)) {
            $remaining = $result['remaining'] ?? 0;
            if (!is_int($remaining)) {
                return;
            }
            if ($remaining > 0) {
                $session->now('warning', t('calendar.google_sync_remaining', ['count' => $remaining]));
            } else {
                $session->now('success', t('calendar.google_sync_finished'));
            }
        }
    }

    public function connect(Request $request, string $locale, GoogleCalendarService $google): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        if (!$google->configured()) {
            return $this->page($locale)->with('google_error', 'calendar.google_not_configured');
        }
        if (DB::table('google_calendar_connections')->where('user_id', $user->id)->whereNotNull('refresh_token')->exists()) {
            return $this->page($locale);
        }
        $state = bin2hex(random_bytes(32));
        $verifier = bin2hex(random_bytes(32));
        $challenge = rtrim(strtr(base64_encode(hash('sha256', $verifier, true)), '+/', '-_'), '=');
        $request->session()->put(self::SESSION_KEY, [
            'state' => $state,
            'verifier' => $verifier,
            'user_id' => (string) $user->id,
            'locale' => $locale,
            'expires' => time() + 600,
        ]);
        return redirect()->away($google->authorizationUrl($state, $challenge));
    }

    public function callback(Request $request, string $locale, GoogleCalendarService $google): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $pending = $request->session()->pull(self::SESSION_KEY);
        $locale = app(\App\Services\LocaleCatalog::class)->resolve(is_array($pending) ? ($pending['locale'] ?? null) : $locale);
        $state = $request->query('state');
        $code = $request->query('code');
        if (
            !is_array($pending) || !is_string($state) || !is_string($pending['state'] ?? null)
            || !hash_equals($pending['state'], $state) || ($pending['user_id'] ?? null) !== (string) $user->id
            || !is_int($pending['expires'] ?? null) || $pending['expires'] < time()
            || !is_string($pending['verifier'] ?? null)
        ) {
            return $this->page($locale)->with('google_error', 'calendar.google_invalid_state');
        }
        if ($request->query('error') !== null || !is_string($code) || $code === '') {
            return $this->page($locale)->with('google_error', 'calendar.google_cancelled');
        }
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $google, $code, $pending, $locale): RedirectResponse {
                if (!DB::table('users')->where('id', $user->id)->exists()) {
                    return redirect()->route('login', ['locale' => $locale]);
                }
                $previous = DB::table('google_calendar_connections')->where('user_id', $user->id)->first();
                if ($previous !== null && $previous->refresh_token !== null) {
                    return $this->page($locale);
                }
                $tokens = $google->exchange($code, $pending['verifier']);
                $previousCalendarId = $previous->calendar_id ?? null;
                $id = $google->calendar($tokens['access_token'], is_string($previousCalendarId) ? $previousCalendarId : null);
                DB::table('google_calendar_connections')->updateOrInsert(['user_id' => $user->id], [
                    'calendar_id' => $id,
                    'refresh_token' => Crypt::encryptString($tokens['refresh_token']),
                    'auto_sync' => false,
                    'auto_sync_status' => null,
                    'auto_sync_at' => null,
                    'sync_habits' => ($previous->auto_sync_status ?? null) === 'reconnect' && (bool) ($previous->sync_habits ?? false),
                    'created_at' => $previous->created_at ?? now(),
                    'updated_at' => now(),
                ]);
                return $this->page($locale)->with('google_status', 'calendar.google_connected');
            });
        } catch (Throwable) {
            // Never expose or log provider response bodies, authorization codes or credentials.
            return $this->page($locale)->with('google_error', 'calendar.google_failed');
        }
    }

    public function sync(Request $request, string $locale, GoogleCalendarSyncService $sync): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $sync, $locale): RedirectResponse {
                $connection = DB::table('google_calendar_connections')->where('user_id', $user->id)->first();
                if ($connection === null || !is_string($connection->refresh_token) || !is_string($connection->calendar_id)) {
                    return $this->page($locale)->with('google_error', 'calendar.google_sync_not_connected');
                }
                try {
                    $result = $sync->reconcile(
                        (string) $user->id,
                        $connection->calendar_id,
                        Crypt::decryptString($connection->refresh_token),
                        $sync->activities(
                            $user,
                            includeHabits: (bool) $connection->sync_habits,
                            includeTasks: (bool) $connection->sync_tasks,
                            includeGoals: (bool) $connection->sync_goals,
                            includeMilestones: (bool) $connection->sync_milestones
                        )
                    );
                } catch (GoogleCalendarReconnectRequired) {
                    DB::table('google_calendar_connections')->where('user_id', $user->id)->update([
                        'refresh_token' => null,
                        'auto_sync' => false,
                        'auto_sync_status' => 'reconnect',
                        'updated_at' => now(),
                    ]);
                    return $this->page($locale)->with('google_error', 'calendar.google_reconnect_required');
                }
                return $this->page($locale)->with('google_sync_result', $result);
            });
        } catch (Throwable) {
            // Do not log secrets or provider response bodies. A repeat sync reconciles partial writes.
            return $this->page($locale)->with('google_error', 'calendar.google_sync_failed');
        }
    }

    public function automatic(Request $request, string $locale, GoogleCalendarService $google): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = $request->boolean('enabled');
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $locale, $enabled, $google): RedirectResponse {
                $query = DB::table('google_calendar_connections')->where('user_id', $user->id)->whereNotNull('refresh_token');
                if (!$query->exists() || ($enabled && !$google->configured())) {
                    return $this->page($locale)->with('google_error', 'calendar.google_sync_not_connected');
                }
                $query->update(['auto_sync' => $enabled, 'auto_sync_status' => null, 'auto_sync_at' => null, 'updated_at' => now()]);
                return $this->page($locale)->with('google_status', $enabled ? 'calendar.google_auto_enabled' : 'calendar.google_auto_disabled');
            });
        } catch (Throwable) {
            return $this->page($locale)->with('google_error', 'calendar.google_failed');
        }
    }

    public function habits(Request $request, string $locale): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $request->validate(['enabled' => ['required', 'boolean']]);
        $enabled = $request->boolean('enabled');
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $locale, $enabled): RedirectResponse {
                $query = DB::table('google_calendar_connections')->where('user_id', $user->id)->whereNotNull('refresh_token');
                if (!$query->exists()) {
                    return $this->page($locale)->with('google_error', 'calendar.google_sync_not_connected');
                }
                $query->update(['sync_habits' => $enabled, 'updated_at' => now()]);
                return $this->page($locale)->with('google_status', $enabled ? 'calendar.google_habits_enabled' : 'calendar.google_habits_disabled');
            });
        } catch (Throwable) {
            return $this->page($locale)->with('google_error', 'calendar.google_failed');
        }
    }

    public function activityType(Request $request, string $locale): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $request->validate([
            'type' => ['required', 'string', \Illuminate\Validation\Rule::in(['tasks', 'goals', 'milestones'])],
            'enabled' => ['required', 'boolean'],
        ]);
        $type = $request->string('type')->toString();
        $column = match ($type) {
            'tasks' => 'sync_tasks',
            'goals' => 'sync_goals',
            'milestones' => 'sync_milestones',
            default => throw \Illuminate\Validation\ValidationException::withMessages(['type' => t('calendar.invalid_filter')]),
        };
        $enabled = $request->boolean('enabled');
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $locale, $column, $enabled): RedirectResponse {
                $query = DB::table('google_calendar_connections')->where('user_id', $user->id)->whereNotNull('refresh_token');
                if (!$query->exists()) {
                    return $this->page($locale)->with('google_error', 'calendar.google_sync_not_connected');
                }
                $query->update([$column => $enabled, 'updated_at' => now()]);
                return $this->page($locale)->with('google_status', 'calendar.google_type_saved');
            });
        } catch (Throwable) {
            return $this->page($locale)->with('google_error', 'calendar.google_failed');
        }
    }

    public function disconnect(Request $request, string $locale, GoogleCalendarService $google): RedirectResponse
    {
        $user = AuthenticatedUser::get($request);
        $request->session()->forget(self::SESSION_KEY);
        try {
            return $this->withLock('aurora:google-calendar:' . $user->id, function () use ($user, $google, $locale): RedirectResponse {
                $query = DB::table('google_calendar_connections')->where('user_id', $user->id);
                $encrypted = $query->value('refresh_token');
                if (!is_string($encrypted)) {
                    return $this->page($locale);
                }
                // Stop local access even if remote revocation is unavailable. Retain the calendar ID for reconnect.
                $query->update(['refresh_token' => null, 'auto_sync' => false, 'auto_sync_status' => null, 'auto_sync_at' => null, 'sync_habits' => false, 'updated_at' => now()]);
                try {
                    $revoked = $google->revoke(Crypt::decryptString($encrypted));
                } catch (Throwable) {
                    $revoked = false;
                }
                return $this->page($locale)->with(
                    $revoked ? 'google_status' : 'google_error',
                    $revoked ? 'calendar.google_disconnected' : 'calendar.google_revoke_failed'
                );
            });
        } catch (Throwable) {
            return $this->page($locale)->with('google_error', 'calendar.google_failed');
        }
    }
}
