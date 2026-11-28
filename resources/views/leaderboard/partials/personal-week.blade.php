<section class="community-personal">
    <div class="community-section-heading">
        <div><h2>{{ t('community.your_week') }}</h2><p>{{ t('community.comparison_note') }}</p></div>
    </div>
    <div class="community-personal-grid">
        @foreach (['active_days', 'activities'] as $key)
            <div class="community-personal-metric" data-metric="{{ $key }}">
                <h3>{{ t('community.' . $key) }}</h3>
                <div class="community-comparison">
                    <div><span>{{ t('community.this_week') }}</span><strong>{{ $own[$key] }}{{ $key === 'active_days' ? '/7' : '' }}</strong></div>
                    <div><span>{{ t('community.last_week') }}</span><strong>{{ $ownPrevious[$key] }}</strong></div>
                </div>
                @php($delta = $own[$key] - $ownPrevious[$key])
                <p class="community-delta {{ $delta > 0 ? 'is-up' : ($delta < 0 ? 'is-down' : 'is-equal') }}">{{ t('community.' . ($delta > 0 ? 'comparison_up' : ($delta < 0 ? 'comparison_down' : 'comparison_equal')), ['count' => abs($delta)]) }}</p>
            </div>
        @endforeach
    </div>
    <div class="community-own-days">
        @foreach ($days as $day)
            @php($done = isset($own['days'][$day->toDateString()]))
            <div class="community-own-day {{ $done ? 'is-active' : '' }} {{ $day->isAfter($now) ? 'is-future' : '' }}">
                <span>{{ $day->locale(app()->getLocale())->isoFormat('ddd') }}</span>
                <span class="community-day-cell" title="{{ t('community.day_count', ['count' => $own['days'][$day->toDateString()] ?? 0]) }}">
                    @if ($done)<x-lucide-check class="aurora-icon" width="16" height="16" aria-hidden="true" />@else<span aria-hidden="true">–</span>@endif
                    <span class="visually-hidden">{{ t('community.day_count', ['count' => $own['days'][$day->toDateString()] ?? 0]) }}</span>
                </span>
            </div>
        @endforeach
    </div>
</section>
