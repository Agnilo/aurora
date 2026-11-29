<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Services\NotificationCenter;
use Illuminate\Console\Command;

class RefreshNotificationReminders extends Command
{
    protected $signature = 'aurora:notifications:refresh';
    protected $description = 'Create due Aurora inbox reminders';

    public function handle(NotificationCenter $center): int
    {
        User::query()->with('preferences')->chunkById(100, function ($users) use ($center) {
            foreach ($users as $user) {
                $center->refreshReminders($user);
            }
        });
        $this->info('Notification reminders refreshed.');
        return self::SUCCESS;
    }
}
