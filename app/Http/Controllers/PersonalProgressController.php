<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\PersonalProgressService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PersonalProgressController extends Controller
{
    public function index(Request $request, string $locale, PersonalProgressService $progress): View
    {
        return view('progress.index', $progress->pageData(
            AuthenticatedUser::get($request),
            $request->query('period'),
            $request->query('date')
        ));
    }
}
