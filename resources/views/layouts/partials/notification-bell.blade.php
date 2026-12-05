<div class="dropdown aurora-inbox" data-inbox
    data-preview="{{ route('notifications.preview', ['locale' => app()->getLocale()]) }}"
    data-refresh="{{ route('notifications.refresh', ['locale' => app()->getLocale()]) }}" data-csrf="{{ csrf_token() }}"
    data-error="{{ t('notifications.load_error') }}" data-label="{{ t('notifications.title') }}">
    <button class="aurora-inbox-bell" type="button" id="aurora-inbox-toggle" data-bs-toggle="dropdown"
        data-bs-auto-close="outside" aria-expanded="false">
        <span class="visually-hidden" data-inbox-accessible-name>{{ t('notifications.title') }}</span>
        <x-lucide-bell width="21" height="21" aria-hidden="true" />
        <span class="aurora-inbox-count" data-inbox-count aria-hidden="true" hidden></span>
    </button>
    <div class="dropdown-menu dropdown-menu-end aurora-inbox-menu" aria-labelledby="aurora-inbox-toggle">
        <div class="aurora-inbox-heading">
            <h2>{{ t('notifications.title') }}</h2>
            <a class="aurora-inbox-icon-link" data-page-skeleton="profile-notifications"
                href="{{ route('notifications.settings', ['locale' => app()->getLocale()]) }}"
                aria-label="{{ t('notifications.settings') }}"
                title="{{ t('notifications.settings') }}"><x-lucide-settings width="17" height="17" /></a>
        </div>
        <div class="aurora-inbox-tools">
            <div class="aurora-inbox-tabs" role="group" aria-label="{{ t('notifications.title') }}">
                <button type="button" data-inbox-filter="all" aria-pressed="true">{{ t('notifications.all') }}</button>
                <button type="button" data-inbox-filter="unread"
                    aria-pressed="false">{{ t('notifications.unread') }}</button>
            </div>
            <form method="POST" action="{{ route('notifications.read-all', ['locale' => app()->getLocale()]) }}"
                data-inbox-action>
                @csrf
                <button type="submit" class="aurora-inbox-text-button">{{ t('notifications.read_all') }}</button>
            </form>
        </div>
        <div class="aurora-inbox-list" data-inbox-list aria-live="polite" aria-busy="true">
            <p class="aurora-inbox-empty">{{ t('notifications.loading') }}</p>
        </div>
        <a class="aurora-inbox-footer"
            href="{{ route('notifications.index', ['locale' => app()->getLocale()]) }}">{{ t('notifications.view_all') }}
            <x-lucide-arrow-right width="15" height="15" /></a>
    </div>
</div>