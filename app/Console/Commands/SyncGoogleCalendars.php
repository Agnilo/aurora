<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\GoogleCalendarReconnectRequired;
use App\Services\GoogleCalendarService;
use App\Services\GoogleCalendarSyncService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Throwable;

final class SyncGoogleCalendars extends Command
{
    protected $signature = 'aurora:google-calendar:sync';
    protected $description = 'Synchronize opted-in Aurora calendars';

    public function handle(GoogleCalendarService $google, GoogleCalendarSyncService $sync): int
    {
        if (!$google->configured()) {
            $this->warn('Google Calendar is not configured.');
            return self::SUCCESS;
        }
        $ids = DB::table('google_calendar_connections')->where('auto_sync', true)
            ->whereNotNull('refresh_token')->orderByRaw('CASE WHEN auto_sync_at IS NULL THEN 0 ELSE 1 END')
            ->orderBy('auto_sync_at')->orderBy('user_id')->limit(20)->pluck('user_id');
        $processed = 0;
        $failed = 0;
        foreach ($ids as $id) {
            if (!is_int($id) && !is_string($id)) {
                continue;
            }
            $lock = Cache::lock('aurora:google-calendar:' . $id, 120);
            if (!$lock->get()) {
                continue;
            }
            try {
                // Recheck after locking so a disconnected/disabled account is never synced.
                $query = DB::table('google_calendar_connections')->where('user_id', $id);
                $connection = (clone $query)->where('auto_sync', true)->whereNotNull('refresh_token')->first();
                $user = User::find($id);
                if ($connection === null || !$user instanceof User || !is_string($connection->calendar_id) || !is_string($connection->refresh_token)) {
                    continue;
                }
                $status = 'ok';
                $enabled = true;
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
                    $status = $result['remaining'] > 0 ? 'partial' : 'ok';
                } catch (GoogleCalendarReconnectRequired) {
                    $status = 'reconnect';
                    $enabled = false;
                    $failed++;
                } catch (Throwable) {
                    // Do not log provider response bodies, user titles or tokens.
                    $status = 'failed';
                    $failed++;
                }
                $changes = ['auto_sync' => $enabled, 'auto_sync_status' => $status, 'auto_sync_at' => now(), 'updated_at' => now()];
                if ($status === 'reconnect') {
                    $changes['refresh_token'] = null;
                }
                $query->update($changes);
                $processed++;
            } finally {
                $lock->release();
            }
        }
        $this->info('Processed: ' . $processed . '; failed: ' . $failed);
        return $failed > 0 ? self::FAILURE : self::SUCCESS;
    }
}
