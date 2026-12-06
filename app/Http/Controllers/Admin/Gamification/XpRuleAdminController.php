<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\{Bonus, XpRule};
use App\Services\Admin\GamificationStatisticsService;
use Illuminate\Http\Request;

class XpRuleAdminController extends Controller
{
    private const DIFFICULTIES = ['task_difficulty_low', 'task_difficulty_medium', 'task_difficulty_high'];
    private const PREMIUM_CONTEXTS = ['milestone_multiplication', 'goal_multiplication'];
    private const XP_CONTEXTS = ['milestone_multiplication', 'goal_multiplication', 'task_multiplication'];

    public function index(): \Illuminate\Contracts\View\View
    {
        $bonuses = Bonus::query()->with('bonusContext')
            ->whereHas('bonusContext', fn($query) => $query->whereIn('key', self::XP_CONTEXTS))
            ->orderBy('id')->get();

        return view('admin.gamification.xp-rules.index', [
            'rules' => XpRule::whereIn('key', self::DIFFICULTIES)->orderByRaw("CASE `key` WHEN 'task_difficulty_low' THEN 1 WHEN 'task_difficulty_medium' THEN 2 ELSE 3 END")->get(),
            'premiums' => $bonuses->filter(fn(Bonus $bonus): bool => in_array($bonus->bonusContext->key ?? '', self::PREMIUM_CONTEXTS, true)),
            'manualBonuses' => $bonuses->filter(fn(Bonus $bonus): bool => ($bonus->bonusContext->key ?? '') === 'task_multiplication'),
            'stats' => app(GamificationStatisticsService::class)->xp(),
        ]);
    }

    public function edit(string $locale, XpRule $xpRule): \Illuminate\Contracts\View\View
    {
        abort_unless(in_array($xpRule->key, self::DIFFICULTIES, true), 404);
        return view('admin.gamification.xp-rules.form', ['rule' => $xpRule]);
    }

    public function update(Request $request, string $locale, XpRule $xpRule): \Illuminate\Http\RedirectResponse
    {
        abort_unless(in_array($xpRule->key, self::DIFFICULTIES, true), 404);
        /** @var array<string, mixed> $validated */
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'xp' => 'required|integer|min:0|max:100000',
            'active' => 'boolean',
        ]);
        $xpRule->update($validated);

        return redirect()->route('admin.gamification.xp-rules.index', app()->getLocale())
            ->with('success', t('admin.xp_rule_updated'));
    }

    public function editBonus(string $locale, Bonus $bonus): \Illuminate\Contracts\View\View
    {
        $percentage = $this->percentage($bonus);
        return view('admin.gamification.xp-rules.bonus-form', compact('bonus', 'percentage'));
    }

    public function updateBonus(Request $request, string $locale, Bonus $bonus): \Illuminate\Http\RedirectResponse
    {
        $percentage = $this->percentage($bonus);
        /** @var array{value: int|float|numeric-string, active: bool|int|string} $data */
        $data = $request->validate([
            'value' => $percentage ? 'required|numeric|min:-100|max:99999899' : 'required|numeric|min:0|max:999999.99',
            'active' => 'required|boolean',
        ]);
        $value = (float) $data['value'];
        $bonus->update([
            'value' => $percentage ? round(1 + $value / 100, 4) : $value,
            'active' => (bool) $data['active'],
        ]);

        return redirect()->route('admin.gamification.xp-rules.index', $locale)
            ->with('success', t('admin.bonus_updated'));
    }

    private function percentage(Bonus $bonus): bool
    {
        $context = $bonus->bonusContext->key ?? '';
        abort_unless(in_array($context, self::XP_CONTEXTS, true), 404);
        return in_array($context, self::PREMIUM_CONTEXTS, true) && $bonus->type === 'multiplier';
    }
}
