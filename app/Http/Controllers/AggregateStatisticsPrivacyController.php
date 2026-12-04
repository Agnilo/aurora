<?php

namespace App\Http\Controllers;

use App\Services\AggregateStatisticsConsentService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

final class AggregateStatisticsPrivacyController extends Controller
{
    public function update(Request $request, string $locale, AggregateStatisticsConsentService $consent): RedirectResponse
    {
        $request->validate(['aggregate_enabled' => ['required', 'boolean']], [
            'aggregate_enabled.required' => t('profile_settings.aggregate_invalid'),
            'aggregate_enabled.boolean' => t('profile_settings.aggregate_invalid'),
        ]);
        $consent->setEnabled(AuthenticatedUser::get($request), $request->boolean('aggregate_enabled'));
        return redirect()->route('profile.privacy', ['locale' => $locale])
            ->with('success', t('profile_settings.aggregate_saved'));
    }
}
