<?php

namespace App\Http\Middleware;

use App\Services\LocaleCatalog;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetAppLocale
{
    /** @param Closure(Request): Response $next */
    public function handle(Request $request, Closure $next): Response
    {
        // Root is resolved inside the web middleware, after the session is started.
        if ($request->is('up') || $request->segment(1) === null) {
            return $next($request);
        }

        $catalog = app(LocaleCatalog::class);
        $first = $request->segment(1);
        if ($catalog->isActive($first)) {
            app()->setLocale($first);
            // This middleware also runs on the web route group, where the session exists.
            if ($request->hasSession()) {
                $request->session()->put('locale', $first);
            }
            return $next($request);
        }

        // Do not redirect a write to another endpoint or repeatedly prefix a disabled locale.
        abort_unless($request->isMethodSafe(), 404);
        if ($request->segment(2) === 'lang') {
            abort(400);
        }
        $locale = $catalog->defaultCode();
        if (preg_match('/^[a-z]{2,3}(?:-[a-z]{2})?$/iD', $first) === 1) {
            return redirect()->route('home', ['locale' => $locale]);
        }
        return redirect('/' . $locale . $request->getRequestUri());
    }
}
