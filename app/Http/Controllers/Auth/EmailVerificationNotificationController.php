<?php

namespace App\Http\Controllers\Auth;

use App\Support\AuthenticatedUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EmailVerificationNotificationController extends Controller
{
    /**
     * Send a new email verification notification.
     */
    public function store(Request $request): RedirectResponse
    {
        if (AuthenticatedUser::get($request)->hasVerifiedEmail()) {
            // return redirect()->intended(route('dashboard', absolute: false));
            return redirect()->intended(route('dashboard', ['locale' => app()->getLocale(),]));

        }

        AuthenticatedUser::get($request)->sendEmailVerificationNotification();

        return back()->with('status', 'verification-link-sent');
    }
}
