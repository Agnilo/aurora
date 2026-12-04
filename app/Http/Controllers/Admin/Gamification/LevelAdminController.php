<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Services\Admin\GamificationStatisticsService;
use App\Models\Level;
use App\Services\Admin\LevelAdminService;
use Illuminate\Http\Request;

class LevelAdminController extends Controller
{
    public function index(): \Illuminate\Contracts\View\View
    {
        $levels = Level::orderBy('level_from')->get();
        return view('admin.gamification.levels.index', compact('levels') + ['stats' => app(GamificationStatisticsService::class)->levels()]);
    }

    public function create(string $locale): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.levels.create');
    }

    public function store(string $locale, Request $request): \Illuminate\Http\RedirectResponse
    {
        $errors = app(LevelAdminService::class)->save(new Level(), $this->validated($request), $locale);
        if ($errors)
            return back()->withErrors($errors)->withInput();
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_created'));
    }

    public function edit(string $locale, Level $level): \Illuminate\Contracts\View\View
    {
        return view('admin.gamification.levels.edit', compact('level'));
    }

    public function update(string $locale, Request $request, Level $level): \Illuminate\Http\RedirectResponse
    {
        $errors = app(LevelAdminService::class)->save($level, $this->validated($request), $locale);
        if ($errors)
            return back()->withErrors($errors)->withInput();
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_updated'));
    }

    public function destroy(string $locale, Level $level): \Illuminate\Http\RedirectResponse
    {
        if (!app(LevelAdminService::class)->delete($level))
            return back()->withErrors(['delete' => t('admin.range_in_use')]);
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_deleted'));
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        /** @var array<string, mixed> $data Laravel validation returns validated input. */
        $data = $request->validate([
            'level_from' => 'required|integer|min:1|max:10000',
            'level_to' => 'required|integer|gte:level_from|max:10000',
            'xp_required' => 'required|integer|min:0|max:100000000',
            'reward_coins' => 'required|integer|min:0|max:100000000',
            'title' => 'required|string|max:255',
        ]);
        return $data;
    }
}
