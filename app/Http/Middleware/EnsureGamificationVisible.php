<?php

namespace App\Http\Middleware;

use App\Services\Preferences\MotivationProfileService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureGamificationVisible
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        if ($user && app(MotivationProfileService::class)->gamificationLevel($user) === 'hidden') {
            if ($request->expectsJson() || !$request->isMethodSafe()) {
                abort(403);
            }
            return redirect()->route('progress.index', ['locale' => $request->route('locale') ?? app()->getLocale()]);
        }

        return $next($request);
    }
}
