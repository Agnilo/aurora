<?php

namespace App\Http\Controllers;

use App\Services\PersonalDataExportService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

final class PersonalDataExportController extends Controller
{
    public function download(Request $request, PersonalDataExportService $exports): JsonResponse
    {
        $user = AuthenticatedUser::get($request);
        $request->validateWithBag('dataExport', [
            'password' => ['required', 'string', 'max:4096', 'current_password'],
        ], [
            'password.required' => t('profile.ui.current_password_required'),
            'password.current_password' => t('profile.ui.current_password_invalid'),
        ]);
        return response()->json($exports->export($user), 200, [
            'Content-Disposition' => 'attachment; filename="aurora-personal-data.json"',
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE);
    }
}
