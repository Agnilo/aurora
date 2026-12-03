<?php

namespace App\Http\Controllers;

use App\Services\Preferences\MotivationOverviewService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\Request;
use Illuminate\View\View;

final class MotivationOverviewController extends Controller
{
    public function index(Request $request, string $locale, MotivationOverviewService $overview): View
    {
        return view('progress.motivation', $overview->pageData(
            AuthenticatedUser::get($request),
            $request->query('compare')
        ));
    }
}
