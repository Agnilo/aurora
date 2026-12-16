<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Http\Requests\Auth\LoginRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /**
     * Display the login view.
     */
    public function create(): View
    {
        return view('auth.login');
    }

    /**
     * Handle an incoming authentication request.
     */
    public function store(LoginRequest $request): RedirectResponse
    {
        $request->authenticate();

        $request->session()->regenerate();

        $catalog = app(\App\Services\LocaleCatalog::class);
        $user = $request->user();
        if (!$user instanceof \App\Models\User) {
            abort(401);
        }
        $selected = $request->session()->pull('locale_selected');
        $locale = $catalog->isActive($selected) && is_string($selected)
            ? $selected
            : ($catalog->preferredFor($user) ?? $catalog->resolve(app()->getLocale()));
        $catalog->remember($user, $locale);
        $request->session()->put('locale', $locale);
        return redirect()->route('dashboard', ['locale' => $locale]);

    }

    /**
     * Destroy an authenticated session.
     */
    public function destroy(Request $request): RedirectResponse
    {
        Auth::guard('web')->logout();

        $request->session()->invalidate();

        $request->session()->regenerateToken();
        $request->session()->put('locale', app()->getLocale());

        return redirect('/');
    }
}
