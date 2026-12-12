<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

final class AccountDeletionService
{
    public function delete(User $user): void
    {
        // Serialize deletion with Google connect, disconnect and sync operations.
        $lock = Cache::lock('aurora:google-calendar:' . $user->id, 120);
        $lock->block(3);
        try {
            [$paths, $encrypted] = DB::transaction(function () use ($user): array {
                $account = User::query()->whereKey($user->getKey())->lockForUpdate()->firstOrFail();
                $details = $account->detailsRelation()->first();
                $paths = [];

                $encrypted = DB::table('google_calendar_connections')
                    ->where('user_id', $account->id)->value('refresh_token');

                foreach (['avatar' => 'avatars', 'cover' => 'covers'] as $field => $directory) {
                    $path = $details?->getAttribute($field);
                    if ($path === null || $path === '') {
                        continue;
                    }
                    if (!is_string($path) || !$this->validPath($path, $directory)) {
                        Log::warning('Account deletion: unexpected profile asset path; manual review required.');
                        continue;
                    }
                    $paths[] = $path;
                    DB::table('account_asset_deletions')->insertOrIgnore([
                        'path' => $path,
                        'created_at' => now(),
                    ]);
                }

                // These Laravel tables do not have foreign keys to the account.
                DB::table('sessions')->where('user_id', $account->id)->delete();
                DB::table('password_reset_tokens')->where('email', $account->email)->delete();

                // Preserve model events and all existing foreign-key cascades.
                if ($account->delete() !== true) {
                    throw new \RuntimeException('Account deletion did not complete.');
                }

                return [$paths, is_string($encrypted) ? $encrypted : null];
            }, 3);

            // The account and local credentials have been deleted. A remote
            // outage must not prevent erasure or cause credentials to be retained.
            if ($encrypted !== null && $encrypted !== '') {
                try {
                    $revoked = app(GoogleCalendarService::class)->revoke(Crypt::decryptString($encrypted));
                } catch (\Throwable) {
                    $revoked = false;
                }
                if (!$revoked) {
                    Log::warning('Account deletion: Google access revocation could not be confirmed.');
                }
            }

        } finally {
            $lock->release();
        }

        foreach ($paths as $path) {
            $this->purgePath($path);
        }
    }

    public function queueUnusedAsset(string $path): void
    {
        if (!$this->validPath($path)) {
            Log::warning('Profile asset cleanup: unexpected path; manual review required.');
            return;
        }
        DB::table('account_asset_deletions')->insertOrIgnore(['path' => $path, 'created_at' => now()]);
        $this->purgePath($path);
    }

    /** Return the number of files which still require a retry. */
    public function purgePending(): int
    {
        $failed = 0;
        DB::table('account_asset_deletions')->select(['id', 'path'])->chunkById(100, function ($rows) use (&$failed): void {
            foreach ($rows as $row) {
                if (!is_string($row->path) || !$this->purgePath($row->path)) {
                    $failed++;
                }
            }
        });
        return $failed;
    }

    private function validPath(string $path, ?string $directory = null): bool
    {
        if (preg_match('~^(avatars|covers)/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$~D', $path) !== 1) {
            return false;
        }
        return $directory === null || str_starts_with($path, $directory . '/');
    }

    private function purgePath(string $path): bool
    {
        if (!$this->validPath($path)) {
            return false;
        }

        try {
            // Protect a file still referenced by another account. When that
            // account is deleted, its own deletion will enqueue the path again.
            $shared = DB::table('user_details')
                ->where('avatar', $path)
                ->orWhere('cover', $path)
                ->exists();

            if (!$shared) {
                foreach (['profile-media', 'public'] as $diskName) {
                    $disk = Storage::disk($diskName);
                    if ($disk->exists($path) && !$disk->delete($path)) {
                        return false;
                    }
                    if ($disk->exists($path)) {
                        return false;
                    }
                }
            }

            DB::table('account_asset_deletions')->where('path', $path)->delete();
            return true;
        } catch (\Throwable) {
            Log::warning('Account asset cleanup failed; scheduled retry required.');
            return false;
        }
    }
}
