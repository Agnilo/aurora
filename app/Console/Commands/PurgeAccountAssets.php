<?php

namespace App\Console\Commands;

use App\Services\AccountDeletionService;
use Illuminate\Console\Command;

final class PurgeAccountAssets extends Command
{
    protected $signature = 'aurora:accounts:purge-assets';

    protected $description = 'Retry removing files belonging to deleted accounts';

    public function handle(AccountDeletionService $deletions): int
    {
        $failed = $deletions->purgePending();
        if ($failed > 0) {
            $this->warn('Some account assets could not be removed. Retry required.');
            return self::FAILURE;
        }
        return self::SUCCESS;
    }
}
