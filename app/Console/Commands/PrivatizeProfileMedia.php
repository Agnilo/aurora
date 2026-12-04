<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

final class PrivatizeProfileMedia extends Command
{
    protected $signature = 'aurora:privacy:move-profile-media {--dry-run : Count files without changing them}';
    protected $description = 'Move legacy profile images outside public storage without changing database paths';

    public function handle(): int
    {
        $public = Storage::disk('public');
        $private = Storage::disk('profile-media');
        $dryRun = (bool) $this->option('dry-run');
        $moved = 0;
        $failed = 0;
        foreach (['avatars', 'covers'] as $directory) {
            foreach ($public->allFiles($directory) as $path) {
                try {
                    if (!is_string($path) || preg_match('~^' . $directory . '/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$~D', $path) !== 1) {
                        $failed++;
                        continue;
                    }
                    $bytes = $public->get($path);
                    if (!is_string($bytes)) {
                        $failed++;
                        continue;
                    }
                    // Never overwrite a different file at the destination.
                    if ($private->exists($path)) {
                        $existing = $private->get($path);
                        if (!is_string($existing) || !hash_equals(hash('sha256', $bytes), hash('sha256', $existing))) {
                            $failed++;
                            continue;
                        }
                    } elseif (!$dryRun && !$private->put($path, $bytes)) {
                        $failed++;
                        continue;
                    }
                    if (!$dryRun) {
                        $verified = $private->get($path);
                        if (!is_string($verified) || !hash_equals(hash('sha256', $bytes), hash('sha256', $verified))) {
                            $failed++;
                            continue;
                        }
                        if (!$public->delete($path) || $public->exists($path)) {
                            $failed++;
                            continue;
                        }
                    }
                    $moved++;
                } catch (\Throwable) {
                    $failed++;
                }
            }
        }
        $this->info(($dryRun ? 'Files ready to move: ' : 'Files moved: ') . $moved);
        if ($failed > 0) {
            $this->error('Files requiring manual review (public copies may remain): ' . $failed);
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
