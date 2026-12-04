@extends('profile.layout', ['activeTab' => 'notifications'])
@section('profile-content')
    <h2 class="pr-section-title">{{ t('notifications.settings') }}</h2>
    <p class="pr-settings-description">{{ t('notifications.settings_subtitle') }}</p>
    <p class="pr-settings-description">{{ t('notifications.pref_visibility_note') }}</p>
    <form method="POST" action="{{ route('notifications.settings.save', ['locale' => app()->getLocale()]) }}"
        class="pr-form">
        @csrf
        <div class="aurora-notifications-settings">
            @foreach ($settings as $key => $enabled)
                <label class="aurora-notifications-setting">
                    <span><strong>{{ t('notifications.pref_' . $key) }}</strong><small>{{ t('notifications.pref_' . $key . '_desc') }}</small></span>
                    <input type="hidden" name="{{ $key }}" value="0">
                    <input type="checkbox" role="switch" name="{{ $key }}" value="1" @checked(old($key, $enabled))>
                </label>
            @endforeach
        </div>
        <div class="pr-actions"><button type="submit" class="pr-button">{{ t('notifications.save') }}</button></div>
    </form>
@endsection