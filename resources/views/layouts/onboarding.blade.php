<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">

<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Aurora')</title>
    @vite(['resources/js/language-switch.js', 'resources/css/vendor/fonts.css', 'resources/css/frontend/app.css', 'resources/js/onboarding.js'])
    @include('layouts.partials.system-toast-assets')
</head>

<body class="pref-onboarding-body">
    <header class="onb-topbar">
        <a href="{{ route('home', ['locale' => app()->getLocale()]) }}" aria-label="Aurora"><img
                src="{{ asset('images/welcome/wordmark-1024-cropped.png') }}" alt="Aurora"></a>
        <nav aria-label="{{ t('app_shell.language') }}">
            @php
                $languageCodes = app(\App\Services\LocaleCatalog::class)->activeCodes();
            @endphp
            @if(count($languageCodes) > 2)
                @include('layouts.partials.language-select')
            @else
                @foreach ($languageCodes as $language)
                    <a href="{{ route('lang.switch', ['locale' => $language]) }}" lang="{{ $language }}"
                        @if(app()->getLocale() === $language) aria-current="page"
                        @endif>{{ strtoupper($language) }}</a>@if (!$loop->last)<span aria-hidden="true">/</span>@endif
                @endforeach
            @endif
        </nav>
    </header>
    <main class="onb-main">@yield('content')</main>
    @include('legal.preview-links')
    @include('layouts.partials.system-toasts')
</body>

</html>