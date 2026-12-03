<?php

namespace App\Support;

use App\Models\User;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;

/** Resolve the user at authenticated application boundaries. */
final class AuthenticatedUser
{
    public static function get(?Request $request = null): User
    {
        $user = $request === null ? auth()->user() : $request->user();

        if (!$user instanceof User) {
            throw new AuthenticationException();
        }

        return $user;
    }
}
