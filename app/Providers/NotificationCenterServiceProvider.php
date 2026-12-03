<?php

namespace App\Providers;

use App\Http\Controllers\NotificationController;
use App\Http\Middleware\SetAppLocale;
use App\Models\Goal;
use App\Models\Milestone;
use App\Models\UserGameDetail;
use App\Services\NotificationCenter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class NotificationCenterServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        if (!$this->app->routesAreCached()) {
            Route::middleware(['web', SetAppLocale::class, 'auth'])->prefix('{locale}/notifications')->name('notifications.')->group(function () {
                Route::get('/', [NotificationController::class, 'index'])->name('index');
                Route::get('/preview', [NotificationController::class, 'preview'])->name('preview');
                Route::post('/refresh', [NotificationController::class, 'refresh'])->middleware('throttle:12,1')->name('refresh');
                Route::post('/read-all', [NotificationController::class, 'readAll'])->name('read-all');
                Route::get('/settings', [NotificationController::class, 'settings'])->name('settings');
                Route::post('/settings', [NotificationController::class, 'saveSettings'])->name('settings.save');
                Route::post('/{notification}/open', [NotificationController::class, 'open'])->whereUuid('notification')->name('open');
                Route::post('/{notification}/dismiss', [NotificationController::class, 'dismiss'])->whereUuid('notification')->name('dismiss');
            });
        }
        Goal::updated(function (Goal $goal): void {
            if ($goal->wasChanged('is_completed') && $goal->is_completed && $goal->user) {
                app(NotificationCenter::class)->publish($goal->user, 'goal', (string) $goal->id, ['goal_id' => $goal->id, 'name' => $goal->title]);
            }
        });
        Milestone::updated(function (Milestone $milestone): void {
            if ($milestone->wasChanged('is_completed') && $milestone->is_completed && $milestone->goal?->user) {
                app(NotificationCenter::class)->publish($milestone->goal->user, 'milestone', (string) $milestone->id, ['goal_id' => $milestone->goal_id, 'name' => $milestone->title]);
            }
        });
        UserGameDetail::updated(function (UserGameDetail $game): void {
            $oldLevel = $game->getOriginal('level');
            $oldMaxLevel = $game->getOriginal('max_level');
            $old = max(1, is_numeric($oldLevel) ? (int) $oldLevel : 0, is_numeric($oldMaxLevel) ? (int) $oldMaxLevel : 0);
            if ($game->wasChanged('level') && $game->level > $old && $game->user) {
                for ($level = $old + 1; $level <= $game->level; $level++) {
                    app(NotificationCenter::class)->publish($game->user, 'level', (string) $level, ['level' => $level]);
                }
            }
        });
    }
}
