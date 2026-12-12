<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote')->hourly();

Schedule::command('aurora:notifications:refresh')->hourly()->withoutOverlapping();
Schedule::command('aurora:interactions:prune')->daily()->withoutOverlapping();
Schedule::command('aurora:accounts:purge-assets')->hourly()->withoutOverlapping();
Schedule::command('aurora:privacy:prune-auth')->hourly()->withoutOverlapping();
Schedule::command('aurora:google-calendar:sync')->everyFifteenMinutes()->withoutOverlapping(15);