<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->extend('url', static fn(\Illuminate\Routing\UrlGenerator $original): \App\Support\LocalizedUrlGenerator => \App\Support\LocalizedUrlGenerator::from($original));
    }

    public function boot(): void
    {
        $this->configureRateLimits();
        \Illuminate\Pagination\Paginator::queryStringResolver(static function (): array {
            $query = request()->query();
            $route = request()->route();
            if ($route instanceof \Illuminate\Routing\Route && is_string($route->getAction('aurora_tab'))) {
                unset($query['tab']); // The localized path already identifies the tab.
            }
            return $query;
        });
        $configuredLocale = config('app.locale');
        $locale = Session::get('locale', $configuredLocale);
        App::setLocale(is_string($locale) ? $locale : (is_string($configuredLocale) ? $configuredLocale : 'lt'));

        ResetPassword::createUrlUsing(function (mixed $user, string $token) {
            if (!$user instanceof \App\Models\User) {
                throw new \LogicException('Password reset requires an Aurora user.');
            }
            return route('password.reset', [
                'locale' => app()->getLocale(),
                'token' => $token,
                'email' => $user->getEmailForPasswordReset(),
            ]);
        });

        VerifyEmail::createUrlUsing(function (\App\Models\User $user) {
            $expire = config('auth.verification.expire', 60);
            return URL::temporarySignedRoute(
                'verification.verify',
                now()->addMinutes(is_numeric($expire) ? (float) $expire : 60),
                [
                    'locale' => app()->getLocale(),
                    'id' => $user->getKey(),
                    'hash' => sha1($user->email),
                ]
            );
        });
    }

    private function configureRateLimits(): void
    {
        foreach (['registration' => [5, 20], 'login-ip' => [30, 300], 'recovery' => [5, 20], 'survey' => [20, 120], 'password-check' => [10, 60]] as $name => [$minute, $hour]) {
            \Illuminate\Support\Facades\RateLimiter::for($name, function (\Illuminate\Http\Request $request) use ($name, $minute, $hour) {
                $response = function (\Illuminate\Http\Request $request, array $headers) {
                    $retryAfter = $headers['Retry-After'] ?? 60;
                    $seconds = is_numeric($retryAfter) ? (int) $retryAfter : 60;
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
