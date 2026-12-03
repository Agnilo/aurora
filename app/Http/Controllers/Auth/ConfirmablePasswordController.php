<?php

namespace App\Http\Controllers\Auth;

use App\Support\AuthenticatedUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class ConfirmablePasswordController extends Controller
{
    /**
     * Show the confirm password view.
     */
    public function show(): View
    {
        return view('auth.confirm-password');
    }

    /**
     * Confirm the user's password.
     */
    public function store(Request $request): RedirectResponse
    {
        $request->validate(['password' => ['required', 'string', 'max:4096']]);

        if (
            !Auth::guard('web')->validate([
                'email' => AuthenticatedUser::get($request)->email,
                'password' => $request->password,
            ])
        ) {
            throw ValidationException::withMessages([
                'password' => t('auth.incorrect_password'),
            ]);
        }

        $request->session()->put('auth.password_confirmed_at', time());

        // return redirect()->intended(route('dashboard', absolute: false));
        return redirect()->intended(route('dashboard', ['locale' => app()->getLocale(),]));
    }
}
