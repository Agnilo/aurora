<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\ProfileService;
use App\Support\AuthenticatedUser;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;

final class ProfileMediaController extends Controller
{
    public function show(Request $request, string $locale, User $user, string $kind, ProfileService $profiles): Response
    {
        $viewer = AuthenticatedUser::get($request);
        abort_unless(in_array($kind, ['avatar', 'cover'], true), 404);
        if (!$viewer->is($user)) {
            abort_unless($kind === 'avatar' && $profiles->participates($viewer) && $profiles->participates($user), 404);
        }
        $path = $user->details->getAttribute($kind);
        $directory = $kind === 'avatar' ? 'avatars' : 'covers';
        abort_unless(is_string($path) && preg_match('~^' . $directory . '/[A-Za-z0-9_-]+\.[A-Za-z0-9]+$~D', $path) === 1, 404);
        $disk = Storage::disk('profile-media');
        abort_unless($disk->exists($path), 404);
        $bytes = $disk->get($path);
        abort_unless(is_string($bytes), 404);
        $info = @getimagesizefromstring($bytes);
        abort_unless(is_array($info), 404);
        $mime = match ($info[2]) {
            IMAGETYPE_JPEG => 'image/jpeg',
            IMAGETYPE_PNG => 'image/png',
            IMAGETYPE_GIF => 'image/gif',
            IMAGETYPE_WEBP => 'image/webp',
            IMAGETYPE_BMP => 'image/bmp',
            default => null,
        };
        abort_if($mime === null, 404);

        return response($bytes, 200, [
            'Content-Type' => $mime,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
