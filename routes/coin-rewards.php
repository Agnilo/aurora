<?php

use App\Http\Controllers\Admin\Gamification\CoinRewardAdminController;
use App\Http\Middleware\SetAppLocale;
use App\Services\CoinRewardService;
use Illuminate\Support\Facades\Route;

Route::group([
    'prefix' => '{locale}/admin/gamification',
    'as' => 'admin.gamification.',
    'middleware' => ['auth', 'role:admin', SetAppLocale::class],
], function () {
    Route::get('/coin-rewards', [CoinRewardAdminController::class, 'edit'])->name('coin-rewards.edit');
    Route::put('/coin-rewards', [CoinRewardAdminController::class, 'update'])->name('coin-rewards.update');
    Route::get('/coin-rewards/{activity}/edit', [CoinRewardAdminController::class, 'editActivity'])
        ->whereIn('activity', CoinRewardService::ACTIVITY_TYPES)->name('coin-rewards.activity.edit');
    Route::put('/coin-rewards/{activity}', [CoinRewardAdminController::class, 'updateActivity'])
        ->whereIn('activity', CoinRewardService::ACTIVITY_TYPES)->name('coin-rewards.activity.update');
});
