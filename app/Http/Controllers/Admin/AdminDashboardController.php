<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardStatisticsService;
use App\Services\Admin\AdminAggregateStatisticsService;
use App\Services\Admin\AdminPersonalizationStatisticsService;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(AdminDashboardStatisticsService $statistics, AdminPersonalizationStatisticsService $personalization, AdminAggregateStatisticsService $aggregate): View
    {
        return view('admin.dashboard', [
            'stats' => $statistics->overview(),
            'personalization' => $personalization->overview(),
            'aggregate' => $aggregate->overview(),
        ]);
    }
}
