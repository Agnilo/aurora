@forelse ($notifications as $notification)
@php($present = app(\App\Services\NotificationCenter::class)->presentation($notification))
<div class="aurora-inbox-item {{ $notification->read_at ? '' : 'is-unread' }}">
    <form class="aurora-inbox-open" method="POST"
        action="{{ route('notifications.open', ['locale' => app()->getLocale(), 'notification' => $notification->id]) }}">
        @csrf
        <button type="submit" class="aurora-inbox-item-button">
            <span class="aurora-inbox-symbol tone-{{ $present['tone'] }}"><x-dynamic-component
                    :component="$present['icon']" width="20" height="20" aria-hidden="true" /></span>
            <span class="aurora-inbox-copy">
                <strong>{{ $present['title'] }}</strong>
                <span>{{ $present['body'] }}</span>
                <time
                    datetime="{{ $notification->created_at->toIso8601String() }}">{{ $notification->created_at->locale(app()->getLocale())->diffForHumans() }}</time>
            </span>
            @unless($notification->read_at)<span class="aurora-inbox-dot"
            aria-label="{{ t('notifications.unread') }}"></span>@endunless
        </button>
    </form>
    <form method="POST"
        action="{{ route('notifications.dismiss', ['locale' => app()->getLocale(), 'notification' => $notification->id]) }}"
        data-inbox-action>
        @csrf
        <button type="submit" class="aurora-inbox-dismiss" aria-label="{{ t('notifications.dismiss') }}"
            title="{{ t('notifications.dismiss') }}"><x-lucide-x width="15" height="15" /></button>
    </form>
</div>
@empty
<div class="aurora-inbox-empty">
    <x-lucide-bell width="24" height="24" aria-hidden="true" />
    <p>{{ t($filter === 'unread' ? 'notifications.empty_unread' : 'notifications.empty') }}</p>
</div>
@endforelse