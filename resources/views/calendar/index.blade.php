@extends('layouts.app')

@section('title', t('calendar.title') . ' | Aurora')

@section('content')
    <div class="container goals-page pl-page apc-page" data-planning-calendar data-error="{{ t('calendar.load_error') }}">
        <header class="gp-heading">
            <div>
                <h1>{{ t('calendar.title') }}</h1>
                <p class="gp-description">{{ t('calendar.description') }}</p>
            </div>
            <a class="agc-button agc-button--secondary" data-page-skeleton="google-calendar"
                href="{{ route('calendar.google.index', ['locale' => app()->getLocale()]) }}">
                <x-lucide-calendar-days class="aurora-icon" width="17" height="17" aria-hidden="true" />
                {{ t('calendar.google_title') }}
            </a>
        </header>
        <p data-apc-feedback class="apc-feedback" role="alert" hidden></p>
        <div data-apc-content>
            @include('calendar.content')
        </div>
    </div>
@endsection