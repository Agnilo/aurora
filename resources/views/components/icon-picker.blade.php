@props([
    'name' => 'icon',
    'id' => 'icon-picker',
    'value' => null,
    'button' => null,
    'icons' => null,
])

@php
    // Read the installed package, so updates automatically add new icons.
    $provider = new \ReflectionClass(\MallardDuck\LucideIcons\BladeLucideIconsServiceProvider::class);
    $packageRoot = dirname($provider->getFileName(), 2);
    $iconDirectory = $packageRoot . '/resources/svg/icons';
    if (!is_dir($iconDirectory)) {
        $iconDirectory = $packageRoot . '/resources/svg';
    }
    $availableIcons = array_map(
        fn($file) => pathinfo($file, PATHINFO_FILENAME),
        glob($iconDirectory . '/*.svg') ?: []
    );
    sort($availableIcons, SORT_NATURAL);
    $selectedIcon = (string) ($value ?? '');
@endphp

<div class="aurora-icon-picker">
    <div class="form-label fw-semibold" id="{{ $id }}-label">
        {{ $button ?? t('lookup.icon') }}
    </div>
    <details class="aurora-icon-dropdown" id="{{ $id }}" data-icon-dropdown>
        <summary class="aurora-icon-trigger" aria-labelledby="{{ $id }}-label">
            <span data-icon-preview>
                <x-stored-lucide :name="$selectedIcon ?: 'minus'" />
            </span>
            <x-lucide-chevron-down class="aurora-icon aurora-icon-trigger-arrow" width="16" height="16"
                aria-hidden="true" />
        </summary>
        <input type="hidden" name="{{ $name }}" value="{{ $selectedIcon }}" data-icon-value>

        <div class="aurora-icon-panel">
            <input type="search" class="aurora-icon-search" data-icon-search placeholder="{{ t('lookup.icon_search') }}"
                aria-label="{{ t('lookup.icon_search') }}" autocomplete="off">
            <div class="aurora-icon-options" role="group" aria-labelledby="{{ $id }}-label">
                <button type="button" class="aurora-icon-choice" data-icon-choice=""
                    aria-label="{{ t('lookup.icon_none') }}"
                    aria-pressed="{{ $selectedIcon === '' ? 'true' : 'false' }}">
                    <x-lucide-minus class="aurora-icon" width="22" height="22" aria-hidden="true" />
                </button>
                @foreach ($availableIcons as $iconName)
                    <button type="button" class="aurora-icon-choice" data-icon-choice="{{ $iconName }}"
                        aria-label="{{ str_replace('-', ' ', $iconName) }}"
                        aria-pressed="{{ $selectedIcon === $iconName ? 'true' : 'false' }}">
                        @svg('lucide-' . $iconName, 'aurora-icon', ['width' => 22, 'height' => 22, 'aria-hidden' => 'true'])
                    </button>
                @endforeach
            </div>
            <p class="aurora-icon-empty" data-icon-empty hidden>{{ t('lookup.icon_no_results') }}</p>
        </div>
    </details>
</div>