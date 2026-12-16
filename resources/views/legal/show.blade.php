<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ t('legal.' . $document) }} | Aurora</title>
    @vite(['resources/js/language-switch.js', 'resources/css/vendor/fonts.css', 'resources/css/frontend/welcome.css'])
</head>
<body class="welcome-page legal-page">
    <a class="welcome-skip" href="#main">{{ t('welcome.skip') }}</a>
    <div class="welcome-shell">
        <header class="welcome-header">
            <a class="welcome-wordmark" href="{{ route('home', ['locale' => app()->getLocale()]) }}" aria-label="Aurora">
                <img class="welcome-logo" src="{{ asset('images/welcome/wordmark-1024-cropped.png') }}" alt="Aurora">
            </a>
            <nav class="welcome-languages" aria-label="{{ t('welcome.language') }}">
                @php
                    $languageCodes = app(\App\Services\LocaleCatalog::class)->activeCodes();
                @endphp
                @if(count($languageCodes) > 2)
                    @include('layouts.partials.language-select', ['languageDocument' => $document])
                @else
                @foreach ($languageCodes as $language)
                    <a href="{{ route('legal.show', ['locale' => $language, 'document' => $document]) }}"
                        lang="{{ $language }}" hreflang="{{ $language }}"
                        @if (app()->getLocale() === $language) aria-current="page" @endif>{{ strtoupper($language) }}</a>
                    @if (!$loop->last)<span aria-hidden="true">/</span>@endif
                @endforeach
                @endif
            </nav>
        </header>
        <main class="legal-main" id="main">
            <a class="legal-back" href="{{ route('home', ['locale' => app()->getLocale()]) }}">
                <x-lucide-arrow-left class="aurora-icon" width="17" height="17" aria-hidden="true" />
                {{ t('legal.home') }}
            </a>
            <h1>{{ t('legal.' . $document) }}</h1>
            <nav class="legal-navigation" aria-label="{{ t('legal.navigation') }}">
                @foreach (['privacy', 'terms', 'cookies'] as $item)
                    <a href="{{ route('legal.show', ['locale' => app()->getLocale(), 'document' => $item]) }}"
                        @if ($item === $document) aria-current="page" @endif>{{ t('legal.' . $item) }}</a>
                @endforeach
            </nav>
            <p class="legal-draft">{{ t('legal.draft') }}</p>
            @if($documentLocale !== app()->getLocale())
                <p class="legal-draft">{{ t('legal.document_locale_fallback') }}</p>
            @endif
            <article class="legal-document" lang="{{ $documentLocale }}">{{ $html }}</article>
        </main>
        @include('layouts.partials.public-footer')
    </div>
</body>
</html>
