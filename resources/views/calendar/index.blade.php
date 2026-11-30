@extends('layouts.app')

@section('title', t('calendar.title') . ' | Aurora')

@section('content')
    <link rel="stylesheet" href="{{ asset('css/aurora-planning-calendar.css') }}">
    <script defer src="{{ asset('js/aurora-planning-calendar.js') }}"></script>
    <div class="container goals-page pl-page apc-page" data-planning-calendar data-error="{{ t('calendar.load_error') }}">
        <header class="gp-heading">
            <div>
                <h1>{{ t('calendar.title') }}</h1>
                <p class="gp-description">{{ t('calendar.description') }}</p>
            </div>
        </header>
        <p data-apc-feedback class="apc-feedback" role="alert" hidden></p>
        <div data-apc-content>
            @include('calendar.content')
        </div>
    </div>
@endsection