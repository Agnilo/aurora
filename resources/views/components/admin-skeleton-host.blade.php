<div data-admin-skeleton-host data-admin-base="{{ route('admin.dashboard', ['locale' => app()->getLocale()]) }}"
    data-admin-route-map="{{ json_encode(array_flip(\App\Support\LocalizedRoutes::SEGMENTS), JSON_THROW_ON_ERROR) }}"
    hidden aria-hidden="true"></div>