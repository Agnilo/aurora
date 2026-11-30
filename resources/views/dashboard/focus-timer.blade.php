<section class="dashboard-ui-card dashboard-ui-panel af-dashboard" data-focus-dashboard
    data-free-label="{{ t('focus.free') }}" aria-labelledby="dashboard-focus-title">
    <div class="dashboard-ui-panel-header">
        <h2 id="dashboard-focus-title">{{ t('focus.title') }}</h2>
        <a class="dashboard-ui-panel-link"
            href="{{ route('focus.index', ['locale' => app()->getLocale()]) }}">{{ t('focus.timer') }}
        </a>
    </div>
    <div class="af-dashboard-body">
        <div class="af-dashboard-clock">
            <svg viewBox="0 0 160 160" aria-hidden="true" focusable="false">
                <circle class="af-track" cx="80" cy="80" r="72" />
                <circle class="af-ring" data-focus-ring cx="80" cy="80" r="72" pathLength="100"
                    stroke-dasharray="100 100" transform="rotate(-90 80 80)" />
            </svg>
            <div class="af-dashboard-clock-copy">
                <strong data-focus-time>--:--</strong>
                <span data-focus-mode-label>{{ t('focus.work') }}</span>
                <small data-focus-paused hidden>{{ t('focus.paused') }}</small>
            </div>
        </div>
        <div class="af-dashboard-controls">
            <div class="af-dashboard-actions">
                <button type="button" class="af-dashboard-stop" data-focus-action="stop" disabled
                    title="{{ t('focus.stop') }}" aria-label="{{ t('focus.stop') }}"><x-lucide-square width="16"
                        height="16" aria-hidden="true" /></button>
                <button type="button" class="af-dashboard-toggle" data-focus-action="toggle" disabled
                    aria-label="{{ t('focus.start') }}">
                    <span data-focus-play><x-lucide-play width="16" height="16" aria-hidden="true" /></span>
                    <span data-focus-pause hidden><x-lucide-pause width="16" height="16" aria-hidden="true" /></span>
                    <span data-focus-action-label>{{ t('focus.start') }}</span>
                </button>
            </div>
            <div class="af-modes af-dashboard-modes" role="group" aria-label="{{ t('focus.timer') }}">
                @foreach(['work', 'short', 'long'] as $mode)
                    <button type="button" data-focus-mode="{{ $mode }}"
                        aria-pressed="{{ $mode === 'work' ? 'true' : 'false' }}" disabled>{{ t('focus.' . $mode) }}</button>
                @endforeach
            </div>
            <p class="af-dashboard-task" data-focus-dashboard-task>{{ t('focus.free') }}</p>
            <p class="af-dashboard-stat"><span>{{ t('focus.today') }}</span><strong data-focus-today>—</strong></p>
        </div>
    </div>
    <p class="af-dashboard-error" data-focus-dashboard-error role="alert" hidden>{{ t('focus.error') }}</p>
</section>