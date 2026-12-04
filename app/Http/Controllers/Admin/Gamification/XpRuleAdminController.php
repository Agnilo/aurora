<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Models\XpRule;
use Illuminate\Http\Request;

class XpRuleAdminController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.xp-rules.index', [
            'rules' => XpRule::orderBy('key')->get(),
            'stats' => app(GamificationStatisticsService::class)->xp(),
        ]);
    }

    public function edit(string $locale, XpRule $xpRule): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.xp-rules.form', [
            'rule' => $xpRule,
        ]);
    }

    public function update(Request $request, string $locale, XpRule $xpRule): \Illuminate\Http\RedirectResponse
    {
        /** @var array<string, mixed> $validated Validated by the rules below. */
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'xp' => 'required|integer|min:0|max:100000',
            'active' => 'boolean',
        ]);

        $xpRule->update($validated);

        return redirect()
            ->route('admin.gamification.xp-rules.index', app()->getLocale())
            ->with('success', t('admin.xp_rule_updated'));
    }
}
