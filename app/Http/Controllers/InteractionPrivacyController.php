<?php

namespace App\Http\Controllers;

use App\Services\InteractionService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class InteractionPrivacyController extends Controller
{
    public function update(Request $request, string $locale, InteractionService $interactions): RedirectResponse
    {
        $request->validate(['enabled' => ['required', 'boolean']], [
            'enabled.required' => t('profile_settings.interaction_invalid'),
            'enabled.boolean' => t('profile_settings.interaction_invalid'),
        ]);
        $interactions->setEnabled(AuthenticatedUser::get($request), $request->boolean('enabled'));
        return redirect()->route('profile.privacy', ['locale' => $locale])
            ->with('success', t('profile_settings.interaction_saved'));
    }
}
