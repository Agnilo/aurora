<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileService;
use App\Services\Preferences\StreakVisibilityService;

class PublicProfileController extends Controller
{
    public function show(string $locale, User $user, StreakVisibilityService $streakVisibility, ProfileService $profiles): \Illuminate\Contracts\View\View
    {
        return view('public.show', $profiles->publicPage($user, $streakVisibility));
    }
}
