<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileService;
use App\Services\Preferences\StreakVisibilityService;

class PublicProfileController extends Controller
{
    public function show($locale, User $user, StreakVisibilityService $streakVisibility, ProfileService $profiles)
    {
        return view('public.show', $profiles->publicPage($user, $streakVisibility));
    }
}
