<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\BadgeAwardingService;
use Illuminate\Console\Command;

class BackfillBadges extends Command
{
    protected $signature = 'aurora:badges:backfill {--user= : Limit to a user ID}';
    protected $description = 'Award eligible missing badges without changing XP or coins';

    public function handle(): int
    {
        $query = User::query();
        if ($this->option('user') !== null) {
            $id = $this->option('user');
            if (!ctype_digit((string) $id) || (int) $id < 1 || !User::query()->whereKey($id)->exists()) {
                $this->error('Invalid user ID.');
                return self::FAILURE;
            }
            $query->whereKey($id);
        }
        $awarded = 0;
        $users = 0;
        $query->chunkById(100, function ($chunk) use (&$awarded, &$users) {
            foreach ($chunk as $user) {
                $awarded += BadgeAwardingService::checkAll($user);
                $users++;
            }
        });
        $this->info("Users checked: {$users}; new badges: {$awarded}.");
        return self::SUCCESS;
    }
}
