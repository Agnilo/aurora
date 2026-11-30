<link rel="stylesheet" href="{{ asset('css/aurora-focus.css') }}?v=4">
<script defer src="{{ asset('js/aurora-focus.js') }}?v=4"></script>
<div class="af-mini" data-focus-mini hidden
    data-endpoint="{{ route('focus.action', ['locale' => app()->getLocale()]) }}" data-csrf="{{ csrf_token() }}"
    data-labels="{{ json_encode(collect(['work', 'short', 'long', 'start', 'pause', 'resume', 'stop', 'ready', 'paused', 'finished', 'conflict', 'error', 'settings_saved', 'round', 'minutes', 'seconds', 'confirm_stop'])->mapWithKeys(fn($key) => [$key => t('focus.' . $key)])->put('cancel', t('plans.form.cancel')), JSON_UNESCAPED_UNICODE) }}">
    <a class="af-mini-link" href="{{ route('focus.index', ['locale' => app()->getLocale()]) }}"
        title="{{ t('focus.title') }}">
        <x-lucide-timer width="18" height="18" aria-hidden="true" />
        <span><small class="af-mini-label" data-focus-mini-label>{{ t('focus.ready') }}</small><strong
                data-focus-mini-time>25:00</strong></span>
    </a>
    <button type="button" class="af-mini-action" data-focus-action="toggle" hidden aria-label="{{ t('focus.pause') }}">
        <span data-focus-play><x-lucide-play width="15" height="15" aria-hidden="true" /></span>
        <span data-focus-pause hidden><x-lucide-pause width="15" height="15" aria-hidden="true" /></span>
    </button>
</div>

<dialog class="af-confirm-dialog" data-focus-confirm aria-labelledby="af-confirm-title"
    aria-describedby="af-confirm-description">
    <div class="af-confirm-icon" aria-hidden="true"><x-lucide-square width="23" height="23" /></div>
    <h2 id="af-confirm-title">{{ t('focus.stop') }}</h2>
    <p id="af-confirm-description">{{ t('focus.confirm_stop') }}</p>
    <div class="af-confirm-actions">
        <button type="button" value="cancel" autofocus>{{ t('plans.form.cancel') }}</button>
        <button type="button" value="stop" class="af-confirm-primary">{{ t('focus.stop') }}</button>
    </div>
</dialog>