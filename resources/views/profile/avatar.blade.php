@extends('profile.layout', ['activeTab' => 'avatar'])

@section('profile-content')
    <h2 class="pr-section-title">
        {{ t('profile.ui.photo_title') }}
    </h2>

    <form action="{{ route('profile.avatar.update', ['locale' => app()->getLocale()]) }}" method="POST"
        enctype="multipart/form-data" class="pr-form">
        @csrf

        <div class="pr-avatar-editor">
            <div class="pr-avatar pr-avatar-large" aria-hidden="true">
                <img id="avatarPreview"
                    src="{{ $details?->avatar ? route('profile.media', ['locale' => app()->getLocale(), 'user' => $user->id, 'kind' => 'avatar']) : '' }}"
                    alt="" @if(!$details?->avatar) hidden @endif>
                <span id="avatarInitial" @if($details?->avatar) hidden @endif>
                    {{ mb_substr($user->name, 0, 1) }}
                </span>
            </div>

            <div class="pr-field">
                <label for="pr-avatar-file">
                    {{ t('profile.ui.choose_photo') }}
                </label>

                <input id="pr-avatar-file" type="file" name="avatar" accept="image/*" @error('avatar') aria-invalid="true"
                aria-describedby="pr-avatar-error" @enderror>

                @error('avatar')
                    <p id="pr-avatar-error" class="pr-error">{{ $message }}</p>
                @enderror
            </div>
        </div>

        <p class="pr-photo-hint">
            {{ t('profile.ui.photo_hint') }}
        </p>

        <div class="pr-actions pr-avatar-actions">
            @if($details?->avatar)
                <button type="submit" form="pr-remove-avatar-form" class="pr-button-secondary">
                    {{ t('profile.ui.remove_photo') }}
                </button>
            @endif

            <button type="submit" class="pr-button">
                {{ t('button.save') }}
            </button>
        </div>
    </form>

    @if($details?->avatar)
        <form id="pr-remove-avatar-form" action="{{ route('profile.avatar.update', ['locale' => app()->getLocale()]) }}"
            method="POST" hidden>
            @csrf
            <input type="hidden" name="remove_avatar" value="1">
        </form>
    @endif

@endsection