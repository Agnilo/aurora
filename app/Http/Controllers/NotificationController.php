<?php

namespace App\Http\Controllers;

use App\Support\AuthenticatedUser;

use App\Services\NotificationCenter;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationCenter $center)
    {
    }

    /**
     * @return array{0: \Illuminate\Database\Eloquent\Relations\MorphMany<\Illuminate\Notifications\DatabaseNotification, \App\Models\User>, 1: int, 2: string}
     */
    private function data(Request $request): array
    {
        $query = $this->center->inbox(AuthenticatedUser::get($request));
        $unread = (clone $query)->whereNull('read_at')->count();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }
        return [$query, $unread, $filter];
    }

    public function index(Request $request): \Illuminate\Contracts\View\View
    {
        [$query, $unread, $filter] = $this->data($request);
        $notifications = $query->paginate(20)->withQueryString();
        return view('notifications.index', compact('notifications', 'unread', 'filter'));
    }

    public function preview(Request $request): \Illuminate\Http\JsonResponse
    {
        [$query, $unread, $filter] = $this->data($request);
        $notifications = $query->limit(8)->get();
        return response()->json([
            'unread' => $unread,
            'html' => view('notifications.items', compact('notifications', 'filter'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function refresh(Request $request): \Illuminate\Http\JsonResponse
    {
        $this->center->refreshReminders(AuthenticatedUser::get($request));
        return $this->preview($request);
    }

    public function readAll(Request $request, string $locale): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $this->center->inbox(AuthenticatedUser::get($request))->whereNull('read_at')->update(['read_at' => now()]);
        return $request->expectsJson() ? $this->preview($request) : back();
    }

    public function open(Request $request, string $locale, string $notification): \Illuminate\Http\RedirectResponse
    {
        $item = $this->center->inbox(AuthenticatedUser::get($request))->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        return redirect($this->center->destination(AuthenticatedUser::get($request), $item, $locale));
    }

    public function dismiss(Request $request, string $locale, string $notification): \Illuminate\Http\JsonResponse|\Illuminate\Http\RedirectResponse
    {
        $item = $this->center->inbox(AuthenticatedUser::get($request))->whereKey($notification)->firstOrFail();
        $item->forceFill(['dismissed_at' => now(), 'read_at' => $item->read_at ?? now()])->save();
        return $request->expectsJson() ? $this->preview($request) : back();
    }

    public function settings(Request $request): \Illuminate\Contracts\View\View
    {
        $settings = $this->center->settings(AuthenticatedUser::get($request));
        return view('notifications.settings', compact('settings'));
    }

    public function saveSettings(Request $request, string $locale): \Illuminate\Http\RedirectResponse
    {
        $rules = array_fill_keys(NotificationCenter::GROUPS, ['required', 'boolean']);
        /** @var array<string, bool|0|1|'0'|'1'> $settings Validated by the rules below. */
        $settings = $request->validate($rules);
        $settings = array_map(fn($value) => (bool) $value, $settings);
        $this->center->saveSettings(AuthenticatedUser::get($request), $settings);
        return redirect()->route('notifications.settings', ['locale' => $locale])->with('success', t('notifications.settings_saved'));
    }
}
