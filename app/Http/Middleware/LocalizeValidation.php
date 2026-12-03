<?php

namespace App\Http\Middleware;

use App\Services\ValidationLocalization;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class LocalizeValidation
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // No translation lookup for ordinary read-only pages without input.
        if (!$request->isMethodSafe() || $request->query() !== []) {
            $localization = app(ValidationLocalization::class);
            $localization->apply();
        }

        return $next($request);
    }
}
