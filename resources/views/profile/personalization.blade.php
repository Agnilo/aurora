@extends('profile.layout', ['activeTab' => 'personalization'])
@section('profile-content')
    <div>
        <div class="pr-settings-section-heading">
            <h2 class="pr-section-title">{{ t('preferences.ui.motivation') }}</h2><a class="pr-button-secondary"
                href="{{ route('preferences.motivation.create', ['locale' => app()->getLocale()]) }}">{{ t($assessment ? 'profile_settings.retake' : 'profile_settings.take') }}</a>
        </div>
        @if($assessment)
            @include('preferences.partials.profile-summary', ['profileAssessment' => $assessment, 'profileIsAdmin' => false])
        @else
            <p class="pr-settings-description">{{ t('preferences.ui.profile_skipped') }}</p>
        @endif
        @include('profile.preference-fields')
        @include('profile.active-personalization')
    </div>
@endsection