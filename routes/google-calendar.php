<?php

use App\Http\Controllers\GoogleCalendarController;
use Illuminate\Support\Facades\Route;

// Loaded inside the existing {locale} route group in routes/web.php.
Route::middleware('auth')->group(function (): void {
    Route::get('/calendar/google', [GoogleCalendarController::class, 'index'])
        ->name('calendar.google.index');

    Route::post('/calendar/google/connect', [GoogleCalendarController::class, 'connect'])
        ->middleware('throttle:10,1,google-calendar-connect:')
        ->name('calendar.google.connect');

    Route::post('/calendar/google/sync', [GoogleCalendarController::class, 'sync'])
        ->middleware('throttle:10,1,google-calendar-sync:')
        ->name('calendar.google.sync');

    Route::post('/calendar/google/automatic', [GoogleCalendarController::class, 'automatic'])
        ->middleware('throttle:10,1,google-calendar-automatic:')
        ->name('calendar.google.automatic');

    Route::post('/calendar/google/habits', [GoogleCalendarController::class, 'habits'])
        ->middleware('throttle:10,1,google-calendar-habits:')
        ->name('calendar.google.habits');

    Route::post('/calendar/google/activity-type', [GoogleCalendarController::class, 'activityType'])
        ->middleware('throttle:30,1,google-calendar-activity-type:')
        ->name('calendar.google.activity-type');

    Route::post('/calendar/google/disconnect', [GoogleCalendarController::class, 'disconnect'])
        ->middleware('throttle:10,1,google-calendar-disconnect:')
        ->name('calendar.google.disconnect');

    Route::get('/oauth/google-calendar/callback', [GoogleCalendarController::class, 'callback'])
        ->middleware('throttle:20,1,google-calendar-callback:')
        ->name('calendar.google.callback');
});
