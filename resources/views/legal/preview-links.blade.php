@if (app()->environment(['local', 'testing']))
    <nav class="legal-preview-links" aria-label="{{ t('legal.navigation') }}">
        @foreach (['privacy', 'terms', 'cookies'] as $item)
            <a
                href="{{ route('legal.show', ['locale' => app()->getLocale(), 'document' => $item]) }}">{{ t('legal.' . $item) }}</a>
        @endforeach
    </nav>
@endif