<?php

namespace App\Console\Commands;

use App\Services\InteractionService;
use Illuminate\Console\Command;

final class PruneInteractions extends Command
{
    protected $signature = 'aurora:interactions:prune';
    protected $description = 'Delete expired private interaction statistics';

    public function handle(InteractionService $interactions): int
    {
        $count = $interactions->prune();
        $this->info('Deleted interaction windows: ' . $count);
        return self::SUCCESS;
    }
}
