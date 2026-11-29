<?php

namespace App\Http\Controllers;

use App\Services\NotificationCenter;
use Illuminate\Http\Request;

class NotificationController extends Controller
{
    public function __construct(private NotificationCenter $center)
    {
    }

    private function data(Request $request): array
    {
        $query = $this->center->inbox($request->user());
        $unread = (clone $query)->whereNull('read_at')->count();
        $filter = $request->query('filter') === 'unread' ? 'unread' : 'all';
        if ($filter === 'unread') {
            $query->whereNull('read_at');
        }
        return [$query, $unread, $filter];
    }

    public function index(Request $request)
    {
        [$query, $unread, $filter] = $this->data($request);
        $notifications = $query->paginate(20)->withQueryString();
        return view('notifications.index', compact('notifications', 'unread', 'filter'));
    }

    public function preview(Request $request)
    {
        [$query, $unread, $filter] = $this->data($request);
        $notifications = $query->limit(8)->get();
        return response()->json([
            'unread' => $unread,
            'html' => view('notifications.items', compact('notifications', 'filter'))->render(),
        ])->header('Cache-Control', 'private, no-store');
    }

    public function refresh(Request $request)
    {
        $this->center->refreshReminders($request->user());
        return $this->preview($request);
    }

    public function readAll(Request $request, string $locale)
    {
        $this->center->inbox($request->user())->whereNull('read_at')->update(['read_at' => now()]);
        return $request->expectsJson() ? $this->preview($request) : back();
    }

    public function open(Request $request, string $locale, string $notification)
    {
        $item = $this->center->inbox($request->user())->whereKey($notification)->firstOrFail();
        $item->markAsRead();
        return redirect($this->center->destination($request->user(), $item, $locale));
    }

    public function dismiss(Request $request, string $locale, string $notification)
    {
        $item = $this->center->inbox($request->user())->whereKey($notification)->firstOrFail();
        $item->forceFill(['dismissed_at' => now(), 'read_at' => $item->read_at ?? now()])->save();
        return $request->expectsJson() ? $this->preview($request) : back();
    }

    public function settings(Request $request)
    {
        $settings = $this->center->settings($request->user());
        return view('notifications.settings', compact('settings'));
    }

    public function saveSettings(Request $request, string $locale)
    {
        $rules = array_fill_keys(NotificationCenter::GROUPS, ['required', 'boolean']);
        $settings = $request->validate($rules);
        $settings = array_map(fn($value) => (bool) $value, $settings);
        $this->center->saveSettings($request->user(), $settings);
        return redirect()->route('notifications.settings', ['locale' => $locale])->with('success', t('notifications.settings_saved'));
    }
}
