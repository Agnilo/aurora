<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Http\Requests\ProfileUpdateRequest;
use App\Services\AccountDeletionService;
use App\Services\ProfileService;
use App\Services\Preferences\StreakVisibilityService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Redirect;
use Illuminate\View\View;

class ProfileController extends Controller
{
    public function __construct(private readonly ProfileService $profiles)
    {
    }

    public function edit(Request $request): View
    {
        return view('profile.edit', $this->profiles->privatePage(AuthenticatedUser::get($request), 'details'));
    }

    public function update(ProfileUpdateRequest $request, string $locale): RedirectResponse
    {
        /** @var array{name: string, email?: string|null, description?: string|null, handle?: string|null} $data Validated by ProfileUpdateRequest. */
        $data = $request->validated();
        $this->profiles->update(AuthenticatedUser::get($request), $data);

        return redirect()
            ->route('profile.edit', ['locale' => $locale])
            ->with('success', t('profile.updated'));
    }

    public function destroy(Request $request, AccountDeletionService $deletions): RedirectResponse
    {
        $request->validateWithBag('userDeletion', [
            'password' => ['required', 'string', 'max:4096', 'current_password'],
        ]);

        $user = AuthenticatedUser::get($request);
        Auth::logout();
        $deletions->delete($user);
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return Redirect::to('/');
    }

    public function passwordForm(string $locale): View
    {
        return view('profile.password', $this->profiles->privatePage(AuthenticatedUser::get(), 'password'));
    }

    public function updatePassword(Request $request, string $locale): RedirectResponse
    {
        /** @var array{current_password: string, password: string} $validated Validated by the rules below. */
        $validated = $request->validate(
            [
                'current_password' => ['required', 'string', 'max:4096', 'current_password'],
                'password' => ['bail', 'required', 'string', new \App\Rules\PasswordBytes, new \App\Rules\PasswordRequirements, 'confirmed'],
            ],
            [
                'current_password.required' => t('profile.ui.current_password_required'),
                'current_password.current_password' => t('profile.ui.current_password_invalid'),
            ]
        );

        $user = AuthenticatedUser::get($request);
        $user->password = Hash::make($validated['password']);
        $user->save();

        return redirect()
            ->route('profile.password.form', ['locale' => $locale])
            ->with('success', t('profile.ui.password_updated'));
    }

    public function avatar(): \Illuminate\Contracts\View\View
    {
        return view('profile.avatar', $this->profiles->privatePage(AuthenticatedUser::get(), 'avatar'));
    }

    public function updateAvatar(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'avatar' => [
                'nullable',
                'image',
                'mimes:jpg,jpeg,png,webp,gif',
                'dimensions:max_width=4096,max_height=4096',
                'max:2048',
                'prohibited_if:remove_avatar,1',
            ],
            'remove_avatar' => ['sometimes', 'boolean'],
        ]);

        $remove = $request->boolean('remove_avatar');
        $this->profiles->updateAvatar(AuthenticatedUser::get($request), $request->file('avatar'), $remove);

        return back()->with('success', t($remove ? 'profile.ui.photo_removed' : 'profile.ui.photo_updated'));
    }

    public function updateCover(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $request->validate([
            'cover' => 'nullable|image|max:4096'
        ]);

        $this->profiles->updateCover(AuthenticatedUser::get($request), $request->file('cover'));

        return back()->with('success', t('profile.cover_updated'));
    }

    public function badges(string $locale, StreakVisibilityService $streakVisibility): \Illuminate\Contracts\View\View
    {
        return view('profile.badges', $this->profiles->privateBadges(AuthenticatedUser::get(), $streakVisibility));
    }
}
