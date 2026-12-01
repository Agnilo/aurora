@if(!empty($adaptiveCards))
<section
    class="dashboard-adaptive-focus dashboard-adaptive-focus--{{ $adaptiveLayout['level'] }}{{ count($adaptiveCards) > 1 ? ' dashboard-adaptive-focus--multiple' : '' }}"
    aria-label="{{ t('adaptive_dashboard.title') }}">
    @foreach($adaptiveCards as $card)
    <article class="dashboard-adaptive-card" data-adaptive-focus="{{ $card['type'] }}">
        <div class="dashboard-adaptive-content">
            <div class="dashboard-adaptive-heading">
                <span class="dashboard-adaptive-icon" aria-hidden="true">
                    <x-dynamic-component :component="'lucide-' . $card['icon']" class="aurora-icon" width="22"
                        height="22" />
                </span>
                <h2>{{ t('adaptive_dashboard.' . $card['title']) }}</h2>
            </div>
            <div class="dashboard-adaptive-copy">
                @if($card['subject'] !== null)
                    <strong class="dashboard-adaptive-subject">{{ $card['subject'] }}</strong>
                @endif
                <p>{{ t('adaptive_dashboard.' . $card['description']) }}</p>
            </div>
            <div class="dashboard-adaptive-actions">
                @foreach($card['actions'] as $action)
                    <a class="dashboard-adaptive-action"
                        href="{{ route($action['route'], ['locale' => app()->getLocale()] + $action['parameters']) }}">
                        @if($action['label'] === 'new_habit')
                            <x-lucide-plus class="aurora-icon" width="15" height="15" aria-hidden="true" />
                        @endif
                        {{ t('adaptive_dashboard.' . $action['label']) }}
                        @if($action['label'] !== 'new_habit')
                            <x-lucide-arrow-right class="aurora-icon" width="15" height="15" aria-hidden="true" />
                        @endif
                    </a>
                @endforeach
            </div>
        </div>
        @if($card['value'] !== null)
        <div
            class="dashboard-adaptive-metric{{ $card['progress'] !== null ? ' dashboard-adaptive-metric--progress' : '' }}">
            @if($card['progress'] !== null)
            @php($percent = max(0, min(100, (float) $card['progress'])))
                <div class="dashboard-adaptive-ring" role="progressbar"
                    aria-label="{{ t('adaptive_dashboard.' . $card['metric']) }}" aria-valuemin="0" aria-valuemax="100"
                    aria-valuenow="{{ $percent }}" aria-valuetext="{{ $card['value'] }}">
                    <svg viewBox="0 0 100 100" aria-hidden="true" focusable="false">
                        <circle class="dashboard-adaptive-ring-track" cx="50" cy="50" r="43" />
                        @if($percent > 0)
                            <circle class="dashboard-adaptive-ring-fill" cx="50" cy="50" r="43" pathLength="100"
                                stroke-dasharray="{{ $percent }} 100" transform="rotate(-90 50 50)" />
                        @endif
                    </svg>
                    <strong aria-hidden="true">{{ str_replace(' / ', '/', $card['value']) }}</strong>
                </div>
            @else
            <strong class="dashboard-adaptive-number">{{ $card['value'] }}</strong>
            @endif
            <small>{{ t('adaptive_dashboard.' . $card['metric']) }}</small>
        </div>
        @endif
    </article>
    @endforeach
</section>
@endif