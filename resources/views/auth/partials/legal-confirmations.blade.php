<fieldset class="auth-legal-confirmations">
    <legend>{{ t('legal.registration_title') }}</legend>
    <p class="auth-legal-note">{{ t('legal.registration_preview') }}</p>
    @if(!in_array(app()->getLocale(), ['lt', 'en'], true))
        <p class="auth-legal-note">{{ t('legal.document_locale_fallback') }}</p>
    @endif
    <div class="auth-legal-links">
        @foreach (['terms', 'privacy', 'cookies'] as $document)
            <a href="{{ route('legal.show', ['locale' => app()->getLocale(), 'document' => $document]) }}"
                target="_blank" rel="noopener">{{ t('legal.' . $document) }}</a>
        @endforeach
    </div>
    <p class="auth-legal-note">{{ t('legal.new_tab') }}</p>
    <input type="hidden" name="legal_version" value="{{ $legalVersion }}">
    @error('legal_version')<p class="auth-error" role="alert">{{ $message }}</p>@enderror
    @foreach (['terms_accepted', 'privacy_acknowledged'] as $field)
        <div class="auth-field auth-legal-field">
            <label for="{{ $field }}" class="auth-legal-choice">
                <input type="checkbox" id="{{ $field }}" name="{{ $field }}" value="1" required
                    @error($field) aria-invalid="true" aria-describedby="{{ $field }}-error" @enderror>
                <span>{{ t('legal.' . $field) }}</span>
            </label>
            @error($field)<p class="auth-error" id="{{ $field }}-error">{{ $message }}</p>@enderror
        </div>
    @endforeach
</fieldset>
