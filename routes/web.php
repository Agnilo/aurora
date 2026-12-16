<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Session;
use App\Http\Middleware\SetAppLocale;

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\GoalController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\TaskController;
use App\Http\Controllers\LeaderboardController;
use App\Http\Controllers\PublicProfileController;
use App\Http\Controllers\Preferences\OnboardingController;
use App\Http\Controllers\ProfileSettingsController;
use App\Http\Controllers\MascotController;

Route::get('{locale}/lang', function (string $locale) {
    $catalog = app(\App\Services\LocaleCatalog::class);
    abort_unless($catalog->isActive($locale), 400);
    Session::put('locale', $locale);
    $user = request()->user();
    if ($user instanceof \App\Models\User) {
        $catalog->remember($user, $locale);
        Session::forget('locale_selected');
    } else {
        Session::put('locale_selected', $locale);
    }

    return redirect(\App\Support\LocalizedRoutes::switchUrl(request(), $locale));
})->name('lang.switch');

Route::get('/', function () {
    $catalog = app(\App\Services\LocaleCatalog::class);
    $user = request()->user();
    $preferred = $user instanceof \App\Models\User ? $catalog->preferredFor($user) : null;
    return redirect()->route('home', ['locale' => $catalog->resolve(Session::get('locale', $preferred))]);
});

require __DIR__ . '/admin.php';
require __DIR__ . '/coin-rewards.php';

Route::group([
    'prefix' => '{locale}',
    'middleware' => SetAppLocale::class
], function () {

    Route::get('/', function () {
        return view('welcome');
    })->name('home');

    Route::get('/legal/{document}', [\App\Http\Controllers\LegalDocumentController::class, 'show'])
        ->whereIn('document', ['privacy', 'terms', 'cookies'])
        ->name('legal.show');

    Route::middleware('auth')->group(function () {
        Route::get('/plans', [\App\Http\Controllers\PlansController::class, 'index'])->name('plans.index');
        Route::get('/calendar', [\App\Http\Controllers\CalendarController::class, 'index'])->name('calendar.index');
        Route::get('/focus', [\App\Http\Controllers\FocusController::class, 'index'])->name('focus.index');
        Route::post('/focus/action', [\App\Http\Controllers\FocusController::class, 'action'])->middleware('throttle:120,1')->name('focus.action');
        Route::get('/focus/export', [\App\Http\Controllers\FocusController::class, 'export'])->name('focus.export');
        Route::get('/mascot', [MascotController::class, 'edit'])->name('mascot.edit');
        Route::patch('/mascot', [MascotController::class, 'update'])->name('mascot.update');
        Route::resource('tasks', TaskController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('/tasks/{task}/archive', [TaskController::class, 'archive'])->name('tasks.archive');
        Route::resource('habits', \App\Http\Controllers\HabitController::class)->only(['create', 'store', 'edit', 'update']);
        Route::post('/habits/{habit}/complete', [\App\Http\Controllers\HabitController::class, 'complete'])->name('habits.complete');
        Route::post('/habits/{habit}/archive', [\App\Http\Controllers\HabitController::class, 'archive'])->name('habits.archive');
    });

    Route::get('/dashboard', [DashboardController::class, 'index'])
        ->middleware(['auth', 'verified'])
        ->name('dashboard');

    Route::get('/goals/category/{category}', [CategoryController::class, 'show'])
        ->middleware('auth')
        ->name('category.show');

    Route::post('/tasks/{task}/toggle-complete', [TaskController::class, 'toggleComplete'])
        ->middleware('auth')
        ->name('tasks.toggle-complete');

    Route::get('/leaderboard', [LeaderboardController::class, 'index'])
        ->middleware('auth')
        ->name('leaderboard.index');

    Route::post('/leaderboard/participation', [LeaderboardController::class, 'participation'])
        ->middleware('auth')
        ->name('leaderboard.participation');

    Route::get('/public/{user}', [PublicProfileController::class, 'show'])
        ->middleware('auth')
        ->name('public.show');

    Route::get('/profile-media/{user}/{kind}', [\App\Http\Controllers\ProfileMediaController::class, 'show'])
        ->middleware('auth')
        ->whereNumber('user')
        ->whereIn('kind', ['avatar', 'cover'])
        ->name('profile.media');

    Route::get('/progress', [\App\Http\Controllers\PersonalProgressController::class, 'index'])
        ->middleware('auth')
        ->name('progress.index');

    Route::get('/progress/motivation', [\App\Http\Controllers\MotivationOverviewController::class, 'index'])
        ->middleware('auth')
        ->name('progress.motivation');

    Route::post('/progress/motivation/reflection', [\App\Http\Controllers\MotivationOverviewController::class, 'saveReflection'])
        ->middleware(['auth', 'throttle:30,1'])
        ->name('progress.motivation.reflection');

    Route::middleware('auth')->group(function () {
        Route::prefix('profile')->as('profile.')->group(function () {

            Route::get('/', [ProfileController::class, 'edit'])
                ->name('edit');
            Route::patch('/', [ProfileController::class, 'update'])
                ->name('update');
            Route::delete('/', [ProfileController::class, 'destroy'])
                ->middleware('throttle:password-check')
                ->name('destroy');
            Route::get('/password', [ProfileController::class, 'passwordForm'])
                ->name('password.form');
            Route::put('/password', [ProfileController::class, 'updatePassword'])
                ->middleware('throttle:password-check')
                ->name('password.update');
            Route::get('/avatar', [ProfileController::class, 'avatar'])
                ->name('avatar');
            Route::post('/avatar', [ProfileController::class, 'updateAvatar'])
                ->name('avatar.update');
            Route::get('/badges', [ProfileSettingsController::class, 'badges'])
                ->name('badges');
            Route::get('/personalization', [ProfileSettingsController::class, 'personalization'])
                ->name('personalization');
            Route::post('/personalization', [ProfileSettingsController::class, 'savePersonalization'])
                ->name('personalization.save');
            Route::post('/privacy/export', [\App\Http\Controllers\PersonalDataExportController::class, 'download'])
                ->middleware('throttle:password-check')->name('privacy.export');
            Route::get('/privacy', [ProfileSettingsController::class, 'privacy'])
                ->name('privacy');
            Route::post('/privacy', [ProfileSettingsController::class, 'savePrivacy'])
                ->name('privacy.save');
            Route::post('/privacy/interactions', [\App\Http\Controllers\InteractionPrivacyController::class, 'update'])
                ->name('interactions.save');
            Route::post('/privacy/aggregate-statistics', [\App\Http\Controllers\AggregateStatisticsPrivacyController::class, 'update'])
                ->middleware('throttle:30,1')->name('aggregate-statistics.save');

        });
    });

    Route::middleware('auth')->prefix('motivation')->name('preferences.motivation.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Preferences\MotivationController::class, 'create'])->name('create');
        Route::post('/', [\App\Http\Controllers\Preferences\MotivationController::class, 'store'])->middleware('throttle:survey')->name('store');
        Route::post('/later', [\App\Http\Controllers\Preferences\MotivationController::class, 'later'])->name('later');
    });

    Route::resource('users', UserController::class)->except(['show'])
        ->middleware(['auth', 'role:admin']);
    Route::resource('goals', GoalController::class)
        ->middleware('auth');

    Route::name('preferences.onboarding.')->group(function () {
        Route::get('/onboarding', [OnboardingController::class, 'create'])
            ->name('create');

        Route::post('/onboarding', [OnboardingController::class, 'store'])
            ->middleware('throttle:survey')
            ->name('store');

        Route::get('/onboarding/result/{assessment}', [OnboardingController::class, 'result'])
            ->middleware('auth')
            ->whereNumber('assessment')
            ->name('result');
    });

    require __DIR__ . '/auth.php';
    require __DIR__ . '/google-calendar.php';
});

\App\Support\LocalizedRoutes::register();
