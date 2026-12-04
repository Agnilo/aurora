<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardStatisticsService;
use App\Services\Admin\AdminPersonalizationStatisticsService;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(AdminDashboardStatisticsService $statistics, AdminPersonalizationStatisticsService $personalization): View
    {
        return view('admin.dashboard', [
            'stats' => $statistics->overview(),
            'personalization' => $personalization->overview(),
        ]);
    }
}
