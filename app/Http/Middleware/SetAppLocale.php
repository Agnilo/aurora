<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use Illuminate\Support\Facades\App;
use Illuminate\Support\Facades\Session;

class SetAppLocale
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->is('up')) {
            return $next($request);
        }

        $available = config('app.available_locales', ['en', 'lt']);
        $first = $request->segment(1);

        if ($first !== null && in_array($first, $available, true)) {
            App::setLocale($first);
            Session::put('locale', $first);
            return $next($request);
        }

        $locale = Session::get('locale', config('app.locale'));
        if (!in_array($locale, $available, true)) {
            $locale = $available[0] ?? 'lt';
        }

        return redirect('/' . $locale . $request->getRequestUri());
    }
}
