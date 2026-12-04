<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileService;
use App\Services\Preferences\StreakVisibilityService;
use App\Support\AuthenticatedUser;

class PublicProfileController extends Controller
{
    public function show(string $locale, User $user, StreakVisibilityService $streakVisibility, ProfileService $profiles): \Illuminate\Contracts\View\View
    {
        $viewer = AuthenticatedUser::get();

        // The owner can preview their profile without joining the community.
        // Otherwise both accounts must currently participate.
        if (!$viewer->is($user)) {
            abort_unless($profiles->participates($viewer) && $profiles->participates($user), 404);
        }

        return view('public.show', $profiles->publicPage($user, $streakVisibility));
    }
}
