<select class="aurora-language-select" data-aurora-language-switch aria-label="{{ t('app_shell.language') }}">
    @foreach($languageCodes as $code)
        <option
            value="{{ isset($languageDocument) ? route('legal.show', ['locale' => $code, 'document' => $languageDocument]) : route('lang.switch', ['locale' => $code]) }}"
            lang="{{ $code }}" @selected(app()->getLocale() === $code)>{{ strtoupper($code) }}</option>
    @endforeach
</select>