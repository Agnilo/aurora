<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\AdminDashboardStatisticsService;
use App\Services\Admin\AdminAggregateStatisticsService;
use App\Services\Admin\AdminPersonalizationStatisticsService;
use App\Services\Admin\AdminStatisticsPrivacy;
use Illuminate\Contracts\View\View;

class AdminDashboardController extends Controller
{
    public function index(AdminDashboardStatisticsService $statistics, AdminPersonalizationStatisticsService $personalization, AdminAggregateStatisticsService $aggregate, AdminStatisticsPrivacy $privacy): View
    {
        $raw = $statistics->overview();
        return view('admin.dashboard', [
            'stats' => $privacy->statistics($raw),
            'personalization' => $privacy->personalization($personalization->overview(), $raw['users']),
            'aggregate' => $aggregate->overview(),
        ]);
    }
}
