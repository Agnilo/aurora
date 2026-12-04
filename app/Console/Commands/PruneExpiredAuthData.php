<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

final class PruneExpiredAuthData extends Command
{
    protected $signature = 'aurora:privacy:prune-auth {--dry-run : Count expired records without deleting them}';

    protected $description = 'Remove expired database sessions and password reset tokens';

    public function handle(): int
    {
        $now = now();
        $dryRun = (bool) $this->option('dry-run');
        $queries = [];

        if (config('session.driver') === 'database') {
            $minutes = config('session.lifetime');
            $table = config('session.table');
            $connection = config('session.connection');
            if (
                !is_numeric($minutes) || (int) $minutes < 1 || !is_string($table) || $table === ''
                || ($connection !== null && !is_string($connection))
            ) {
                $this->error('Invalid database session configuration; nothing deleted.');
                return self::FAILURE;
            }
            $queries['sessions'] = DB::connection($connection)->table($table)
                ->where('last_activity', '<', $now->copy()->subMinutes((int) $minutes)->getTimestamp());
        } else {
            $this->info('Database session cleanup skipped: a different session driver is configured.');
        }

        // Aurora uses the users password broker. Do not query database tokens
        // when another token storage driver is configured.
        if (config('auth.passwords.users.driver', 'database') === 'database') {
            $minutes = config('auth.passwords.users.expire');
            $table = config('auth.passwords.users.table');
            $connection = config('auth.passwords.users.connection');
            if (
                !is_numeric($minutes) || (int) $minutes < 1 || !is_string($table) || $table === ''
                || ($connection !== null && !is_string($connection))
            ) {
                $this->error('Invalid password reset configuration; nothing deleted.');
                return self::FAILURE;
            }
            $queries['password reset tokens'] = DB::connection($connection)->table($table)
                ->where('created_at', '<', $now->copy()->subMinutes((int) $minutes));
        } else {
            $this->info('Database password reset cleanup skipped: a different token driver is configured.');
        }

        foreach ($queries as $label => $query) {
            // Delete using the expiry predicate itself, not a previously selected
            // list of IDs, so a refreshed record is not removed by stale selection.
            $count = $dryRun ? $query->count() : $query->delete();
            $this->info(($dryRun ? 'Would delete ' : 'Deleted ') . $label . ': ' . $count);
        }

        return self::SUCCESS;
    }
}
