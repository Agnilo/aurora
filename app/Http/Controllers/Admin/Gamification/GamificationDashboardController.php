<?php

namespace App\Http\Controllers\Admin\Gamification;

use App\Http\Controllers\Controller;

class GamificationDashboardController extends Controller
{
    public function index(): \Illuminate\Http\RedirectResponse
    {
        return redirect()->route('admin.dashboard', ['locale' => app()->getLocale()]);
    }
}
