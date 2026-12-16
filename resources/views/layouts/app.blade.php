<!DOCTYPE html>
<html data-aurora-sidebar="collapsed" lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Aurora')</title>
    <link rel="icon" type="image/x-icon" href="data:,">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.date-picker-labels')


    <script>
        // Set before the first paint. Fail open if the Vite module cannot initialize.
        document.documentElement.setAttribute('data-aurora-scene-js', '');
        window.setTimeout(() => {
            if (!document.documentElement.hasAttribute('data-aurora-scene-initialized')) {
                document.documentElement.removeAttribute('data-aurora-scene-js');
            }
        }, 15000);
        try {
            const sidebarState = localStorage.getItem('aurora.sidebar');
            if (sidebarState === 'expanded' || sidebarState === 'collapsed') {
                document.documentElement.dataset.auroraSidebar = sidebarState;
            }
        } catch { }
    </script>
    @vite(['resources/js/language-switch.js', 'resources/css/vendor/fonts.css', 'resources/css/vendor/bootstrap.css', 'resources/css/frontend/app.css', 'resources/js/app.js'])


    @php
        $auroraGameMode = auth()->check() ? app(\App\Services\Preferences\MotivationProfileService::class)->gamificationLevel(auth()->user()) : 'subtle';
        $auroraDefaultPriority = null;
        $auroraDefaultPoints = 0;
        if ($auroraGameMode === 'hidden' && request()->routeIs('goals.create', 'goals.edit', 'goals.store', 'goals.update')) {
            $auroraDefaultPriority = \App\Models\TaskPriority::where('name', 'Medium')->value('id');
            if ($auroraDefaultPriority) {
                $auroraDefaultPoints = app(\App\Services\TaskXpService::class)->pointsForPriority((int) $auroraDefaultPriority);
            }
        }
    @endphp
    @include('layouts.partials.system-toast-assets')
</head>

<body class="aurora-app" data-gamification="{{ $auroraGameMode }}"
    data-default-task-priority="{{ $auroraDefaultPriority }}" data-default-task-points="{{ $auroraDefaultPoints }}"
    data-plan-save-error="{{ t('dashboard.ui.save_error') }}"
    data-calendar-load-error-message="{{ t('dashboard.ui.calendar_load_error') }}">

    @php
        $appBackground = 'images/welcome/eveling-salazar-5uu5Sa--Pcw-unsplash.jpg';
        if (!file_exists(public_path($appBackground))) {
            $appBackground = 'images/welcome/background.webp';
        }
    @endphp
    @if (file_exists(public_path($appBackground)))
        <img class="app-background" src="{{ asset($appBackground) }}" alt="">
    @endif
    <a class="app-skip" href="#main">{{ t('app_shell.skip') }}</a>
    @auth
        @include('layouts.partials.portal-sidebar')
    @endauth
    @include('layouts.partials.header')
    <main id="main" class="app-main">
        @yield('content')
        @auth
            <x-page-skeleton-host />
        @endauth
    </main>

    @include('components.rich-text-editor-template')
    @include('components.goal-settings-template')

    <div class="page-fade-overlay"></div>

    {{-- JS failai --}}
    @include('layouts.partials.system-toasts')
</body>

</html>