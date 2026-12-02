<?php

namespace App\Providers;

use App\Services\TranslationService;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->scoped(TranslationService::class, fn() => new TranslationService());
        $this->app->alias(TranslationService::class, 'translation');
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureRateLimits();
        App::setLocale(Session::get('locale', config('app.locale')));

        ResetPassword::createUrlUsing(function ($user, string $token) {
            return route('password.reset', [
                'locale' => app()->getLocale(),
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        VerifyEmail::createUrlUsing(function ($user) {
            return URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(
                    config('auth.verification.expire', 60)
                ),
                [
                    'locale' => app()->getLocale(),
                    'id' => $user->getKey(),
                    'hash' => sha1($user->getEmailForVerification()),
                ]
            );
        });
    }

    private function configureRateLimits(): void
    {
        foreach (['registration' => [5, 20], 'login-ip' => [30, 300], 'recovery' => [5, 20], 'survey' => [20, 120], 'password-check' => [10, 60]] as $name => [$minute, $hour]) {
            \Illuminate\Support\Facades\RateLimiter::for($name, function ($request) use ($name, $minute, $hour) {
                $response = function ($request, array $headers) {
                    $seconds = (int) ($headers['Retry-After'] ?? 60);
                    $message = t('security.too_many_attempts', ['seconds' => $seconds]);

                    return $request->expectsJson()
                        ? response()->json(['message' => $message], 429, $headers)
                        : response()->view('errors.429', compact('message'), 429, $headers);
                };

                return [
                    \Illuminate\Cache\RateLimiting\Limit::perMinute($minute)->by($name . ':minute:' . $request->ip())->response($response),
                    \Illuminate\Cache\RateLimiting\Limit::perHour($hour)->by($name . ':hour:' . $request->ip())->response($response),
                ];
            });
        }
    }
}
