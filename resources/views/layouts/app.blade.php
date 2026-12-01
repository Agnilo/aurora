<!DOCTYPE html>
<html data-aurora-sidebar="collapsed" lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="UTF-8">
    <title>@yield('title', 'Aurora')</title>
    <link rel="icon" type="image/x-icon" href="data:,">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('layouts.partials.date-picker-labels')

    {{-- Bootstrap CDN --}}
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">

    <script>
        try {
            const sidebarState = localStorage.getItem('aurora.sidebar');
            if (sidebarState === 'expanded' || sidebarState === 'collapsed') {
                document.documentElement.dataset.auroraSidebar = sidebarState;
            }
        } catch { }
    </script>
    @vite(['resources/css/frontend/app.css', 'resources/js/app.js', 'resources/js/aurora-date-picker.js', 'resources/js/aurora-rich-text-editor.js', 'resources/js/aurora-goal-settings.js'])

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:wght@400;500;600&family=JetBrains+Mono:wght@400;500&display=swap"
        rel="stylesheet">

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
    <link rel="stylesheet" href="{{ asset('css/aurora-progress-only.css') }}?v=3">
    @if($auroraGameMode === 'hidden')
        <script defer src="{{ asset('js/aurora-progress-only.js') }}?v=1"></script>
    @endif
    @include('layouts.partials.system-toast-assets')
    <link rel="stylesheet" href="{{ asset('css/aurora-quantity.css') }}">
    <script defer src="{{ asset('js/aurora-quantity.js') }}"></script>
    @if(request()->routeIs('mascot.edit'))
        <link rel="stylesheet" href="{{ asset('css/aurora-mascot-editor-preview.css') }}?v=1">
    @endif
</head>

<body class="aurora-app" data-gamification="{{ $auroraGameMode }}"
    data-default-task-priority="{{ $auroraDefaultPriority }}" data-default-task-points="{{ $auroraDefaultPoints }}"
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
    </main>

    @include('components.rich-text-editor-template')
    @include('components.goal-settings-template')

    <div class="page-fade-overlay"></div>

    {{-- JS failai --}}
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    @include('layouts.partials.system-toasts')
</body>

</html>