<?php

namespace App\Http\Controllers\Auth;

use App\Support\AuthenticatedUser;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class PasswordController extends Controller
{
    /**
     * Update the user's password.
     */
    public function update(Request $request): RedirectResponse
    {
        /** @var array{current_password: string, password: string} $validated Validated by the rules below. */
        $validated = $request->validateWithBag('updatePassword', [
            'current_password' => ['required', 'string', 'max:4096', 'current_password'],
            'password' => ['bail', 'required', 'string', new \App\Rules\PasswordBytes, new \App\Rules\PasswordRequirements, 'confirmed'],
        ]);

        AuthenticatedUser::get($request)->update([
            'password' => Hash::make($validated['password']),
        ]);

        return back()->with('status', 'password-updated');
    }
}
