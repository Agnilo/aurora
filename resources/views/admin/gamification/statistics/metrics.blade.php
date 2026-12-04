<div class="admin-feature-metrics">
    @foreach($metrics as $label => $value)
        <div class="admin-panel admin-feature-metric">
            <div class="admin-feature-metric-heading">
                <span>{{ t('admin.gamification_stats.' . $label) }}</span>
                @if($loop->first)
                    @include('admin.gamification.statistics.info', ['message' => t('admin.gamification_stats.scope') . (isset($scopeExtra) ? ' ' . $scopeExtra : '')])
                @endif
            </div>
            <strong>{{ $value }}</strong>
        </div>
    @endforeach
</div>