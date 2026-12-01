<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;
use App\Models\Level;
use App\Services\Admin\LevelAdminService;
use Illuminate\Http\Request;

class LevelAdminController extends Controller
{
    public function index()
    {
        $levels = Level::orderBy('level_from')->get();
        return view('admin.gamification.levels.index', compact('levels'));
    }

    public function create($locale)
    {
        return view('admin.gamification.levels.create');
    }

    public function store($locale, Request $request)
    {
        $errors = app(LevelAdminService::class)->save(new Level(), $this->validated($request), $locale);
        if ($errors)
            return back()->withErrors($errors)->withInput();
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_created'));
    }

    public function edit($locale, Level $level)
    {
        return view('admin.gamification.levels.edit', compact('level'));
    }

    public function update($locale, Request $request, Level $level)
    {
        $errors = app(LevelAdminService::class)->save($level, $this->validated($request), $locale);
        if ($errors)
            return back()->withErrors($errors)->withInput();
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_updated'));
    }

    public function destroy($locale, Level $level)
    {
        if (!app(LevelAdminService::class)->delete($level))
            return back()->withErrors(['delete' => t('admin.range_in_use')]);
        return redirect()->route('admin.gamification.levels.index', $locale)->with('success', t('admin.range_deleted'));
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'level_from' => 'required|integer|min:1|max:10000',
            'level_to' => 'required|integer|gte:level_from|max:10000',
            'xp_required' => 'required|integer|min:0|max:100000000',
            'reward_coins' => 'required|integer|min:0|max:100000000',
            'title' => 'required|string|max:255',
        ]);
    }
}
