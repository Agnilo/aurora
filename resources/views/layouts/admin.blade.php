<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ t('admin.portal_title') }}</title>
    <link rel="icon" type="image/x-icon" href="data:,">
    @include('layouts.partials.date-picker-labels')
    @vite(['resources/js/language-switch.js', 'resources/css/vendor/fonts.css', 'resources/css/vendor/bootstrap.css', 'resources/css/admin/app.css', 'resources/js/admin.js'])
    @include('layouts.partials.system-toast-assets')
</head>

<body class="admin-body">
    <a class="admin-skip-link" href="#admin-main">{{ t('admin.ui.skip_to_content') }}</a>
    <header class="admin-topbar">
        <div class="admin-header-container">
            @include('admin.partials.header')
        </div>
    </header>

    <div class="admin-layout">
        @include('admin.partials.sidebar')
        <main id="admin-main" class="admin-content" tabindex="-1">
            <div class="admin-container">
                @yield('content')
                <x-admin-skeleton-host />
            </div>
        </main>
    </div>

    @yield('scripts')
    @include('layouts.partials.system-toasts')
</body>

</html>