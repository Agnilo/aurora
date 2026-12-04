@extends('profile.layout', ['activeTab' => 'privacy'])
@section('profile-content')
    <h2 class="pr-section-title">{{ t('profile_settings.privacy') }}</h2>
    <form method="POST" action="{{ route('profile.privacy.save', ['locale' => app()->getLocale()]) }}" class="pr-form">
        @csrf
        <div class="pr-privacy-choice">
            <div>
                <h3>{{ t('profile_settings.community') }}</h3>
                <p class="pr-settings-description">{{ t('profile_settings.community_description') }}</p>
            </div>
            <label class="pr-switch"><input type="hidden" name="participate" value="0"><input type="checkbox" role="switch"
                    name="participate" value="1" aria-label="{{ t('profile_settings.community') }}"
                    @checked(old('participate', $participates))></label>
        </div>
        <div class="pr-actions"><button type="submit" class="pr-button">{{ t('button.save') }}</button></div>
    </form>
    <section class="pr-settings-section" aria-labelledby="interaction-privacy-title">
        <h2 class="pr-section-title" id="interaction-privacy-title">{{ t('profile_settings.interaction_title') }}</h2>
        <form method="POST" action="{{ route('profile.interactions.save', ['locale' => app()->getLocale()]) }}"
            class="pr-form">
            @csrf
            <div class="pr-privacy-choice">
                <p class="pr-settings-description" id="interaction-privacy-description">
                    {{ t('profile_settings.interaction_description') }}
                </p>
                <label class="pr-switch"><input type="hidden" name="enabled" value="0"><input type="checkbox" role="switch"
                        name="enabled" value="1" aria-label="{{ t('profile_settings.interaction_title') }}"
                        aria-describedby="interaction-privacy-description" @checked(old('enabled', $interactionEnabled))></label>
            </div>
            @error('enabled')
            <p class="pr-error">{{ $message }}</p>@enderror
            <div class="pr-actions"><button type="submit" class="pr-button">{{ t('button.save') }}</button></div>
        </form>
    </section>
    <section class="pr-settings-section" aria-labelledby="aggregate-privacy-title">
        <h2 class="pr-section-title" id="aggregate-privacy-title">{{ t('profile_settings.aggregate_title') }}</h2>
        <form method="POST" action="{{ route('profile.aggregate-statistics.save', ['locale' => app()->getLocale()]) }}"
            class="pr-form">
            @csrf
            <div class="pr-privacy-choice">
                <p class="pr-settings-description" id="aggregate-privacy-description">
                    {{ t('profile_settings.aggregate_description') }}
                </p>
                <label class="pr-switch"><input type="hidden" name="aggregate_enabled" value="0"><input type="checkbox"
                        role="switch" name="aggregate_enabled" value="1"
                        aria-label="{{ t('profile_settings.aggregate_title') }}"
                        aria-describedby="aggregate-privacy-description" @checked(old('aggregate_enabled', $aggregateEnabled))></label>
            </div>
            @error('aggregate_enabled')
                <p class="pr-error">{{ $message }}</p>
            @enderror
            <div class="pr-actions"><button type="submit" class="pr-button">{{ t('button.save') }}</button></div>
        </form>
    </section>
    <section class="pr-settings-section" aria-labelledby="data-export-title">
        <h2 class="pr-section-title" id="data-export-title">{{ t('profile_settings.export_title') }}</h2>
        <p class="pr-settings-description">{{ t('profile_settings.export_description') }}</p>
        <details @if($errors->dataExport->any()) open @endif>
            <summary>{{ t('profile_settings.export_open') }}</summary>
            <form method="POST" action="{{ route('profile.privacy.export', ['locale' => app()->getLocale()]) }}"
                class="pr-form">
                @csrf
                <div class="pr-field">
                    <label for="data-export-password">{{ t('profile.ui.current_password') }}</label>
                    <input type="password" name="password" id="data-export-password" autocomplete="current-password"
                        required @error('password', 'dataExport') aria-invalid="true"
                        aria-describedby="data-export-password-error" @enderror>
                    @error('password', 'dataExport')
                    <p class="pr-error" id="data-export-password-error">{{ $message }}</p>@enderror
                </div>
                <div class="pr-actions"><button type="submit"
                        class="pr-button">{{ t('profile_settings.export_download') }}</button></div>
            </form>
        </details>
    </section>
    @if (app()->environment(['local', 'testing']))
        <section class="pr-settings-section" aria-labelledby="privacy-legal-title">
            <h2 class="pr-section-title" id="privacy-legal-title">{{ t('legal.navigation') }}</h2>
            @include('legal.preview-links')
        </section>
    @endif
    <section class="pr-settings-section">
        <h2 class="pr-section-title">{{ t('profile_settings.delete_account') }}</h2>
        <p class="pr-settings-description">{{ t('profile_settings.delete_description') }}</p>
        <details class="pr-delete-details" @if($errors->userDeletion->any()) open @endif>
            <summary>{{ t('profile_settings.delete_account') }}</summary>
            <form method="POST" action="{{ route('profile.destroy', ['locale' => app()->getLocale()]) }}" class="pr-form">
                @csrf @method('DELETE')
                <div class="pr-field"><label for="pr-delete-password">{{ t('profile.ui.current_password') }}</label><input
                        id="pr-delete-password" type="password" name="password" autocomplete="current-password"
                        required>@error('password', 'userDeletion')
                        <p class="pr-error">{{ $message }}</p>@enderror
                </div>
                <div class="pr-actions"><button type="submit"
                        class="pr-delete-button">{{ t('profile_settings.delete_confirm') }}</button></div>
            </form>
        </details>
    </section>
@endsection