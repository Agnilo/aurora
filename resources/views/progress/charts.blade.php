<div class="ap-chart-grid" data-progress-fragment="insights">
    <section class="ap-progress-panel ap-insight" aria-labelledby="ap-balance-heading">
        <h2 id="ap-balance-heading">{{ t('progress.chart_balance') }}</h2>
        <p>{{ t('progress.chart_balance_hint', [
    'max' => $balanceChart['scaleMax']
]) }}</p>
        @if($balanceChart['total'] > 0)
            <div class="ap-balance-layout {{ $balanceChart['radar'] ? 'has-radar' : '' }}">
                @if($balanceChart['radar'])
                    <svg class="ap-radar" viewBox="12 12 216 216" aria-hidden="true">
                        @foreach($balanceChart['rings'] as $ring)
                            <polygon class="ap-radar-grid" points="{{ $ring }}" />
                        @endforeach
                        @foreach($balanceChart['rows'] as $row)
                            <line class="ap-radar-grid" x1="120" y1="120" x2="{{ $row['x'] }}" y2="{{ $row['y'] }}" />
                            <text class="ap-radar-label" x="{{ $row['labelX'] }}" y="{{ $row['labelY'] }}" dy=".35em"
                                text-anchor="middle">{{ $loop->iteration }}</text>
                        @endforeach
                        <polygon class="ap-radar-value" points="{{ $balanceChart['points'] }}" />
                    </svg>
                @endif
                <div class="ap-balance-list">
                    @foreach($balanceChart['rows'] as $row)
                        <div class="ap-balance-row">
                            <div><span>@if($balanceChart['radar'])<span class="ap-axis-number">{{ $loop->iteration }}</span>
                            @endif{{ $row['name'] }}</span><strong>{{ $row['activities'] }} |
                                    {{ number_format($row['share'], 1) }}%</strong></div>
                            <svg class="ap-balance-meter" viewBox="0 0 100 7" preserveAspectRatio="none" aria-hidden="true"
                                focusable="false">
                                <rect x="0" y="0" width="{{ $row['share'] }}" height="7"
                                    fill="{{ $row['color'] ?? 'currentColor' }}" />
                            </svg>
                        </div>
                    @endforeach
                </div>
            </div>
        @else
            <p class="ap-progress-empty">{{ t('progress.chart_no_data') }}</p>
        @endif
    </section>
    <section class="ap-progress-panel ap-insight" aria-labelledby="ap-goal-chart-heading">
        <h2 id="ap-goal-chart-heading">{{ t('progress.chart_goals') }}</h2>
        <p>{{ t('progress.chart_goals_hint') }}</p>
        @if($goalChart['total'] > 0)
            <div class="ap-goal-chart">
                <div class="ap-goal-ring-wrap">
                    <svg class="ap-goal-ring" viewBox="0 0 140 140" aria-hidden="true">
                        <circle class="ap-goal-ring-track" cx="70" cy="70" r="53" />
                        <circle class="ap-goal-ring-value" cx="70" cy="70" r="53" pathLength="100"
                            stroke-dasharray="{{ $goalChart['percent'] }} 100" transform="rotate(-90 70 70)" />
                    </svg>
                    <div class="ap-goal-ring-label">
                        <strong>{{ round($goalChart['percent']) }}%</strong><span>{{ $goalChart['completed'] }} /
                            {{ $goalChart['total'] }}</span>
                    </div>
                </div>
                <div class="ap-goal-legend">
                    <div><i class="ap-goal-done-key"
                            aria-hidden="true"></i><span>{{ t('progress.chart_goal_completed') }}</span><strong>{{ $goalChart['completed'] }}</strong>
                    </div>
                    <div><i class="ap-goal-open-key"
                            aria-hidden="true"></i><span>{{ t('progress.chart_goal_open') }}</span><strong>{{ $goalChart['total'] - $goalChart['completed'] }}</strong>
                    </div>
                </div>
            </div>
        @else
            <p class="ap-progress-empty">{{ t('progress.chart_no_goals') }}</p>
        @endif
    </section>
    @if($showGame)
        <section class="ap-progress-panel ap-insight" aria-labelledby="ap-xp-chart-heading">
            <h2 id="ap-xp-chart-heading">{{ t('progress.chart_xp') }}</h2>
            <p>{{ t($period === 'year' ? 'progress.chart_xp_month_hint' : 'progress.chart_xp_day_hint') }}</p>
            <svg class="ap-xp-line" viewBox="0 0 370 160" aria-hidden="true">
                <line class="ap-radar-grid" x1="42" y1="22" x2="350" y2="22" />
                <line class="ap-radar-grid" x1="42" y1="142" x2="350" y2="142" />
                <line class="ap-xp-zero" x1="42" y1="{{ $seriesChart['zeroY'] }}" x2="350"
                    y2="{{ $seriesChart['zeroY'] }}" />
                <text x="36" y="22" dy=".35em" text-anchor="end">{{ $seriesChart['max'] }}</text>
                <text x="36" y="142" dy=".35em" text-anchor="end">{{ $seriesChart['min'] }}</text>
                @if(count($seriesChart['markers']) > 1)
                    <polygon class="ap-xp-area"
                        points="{{ $seriesChart['markers'][0]['x'] }},{{ $seriesChart['zeroY'] }} {{ $seriesChart['points'] }} {{ $seriesChart['markers'][count($seriesChart['markers']) - 1]['x'] }},{{ $seriesChart['zeroY'] }}" />
                @endif
                <polyline class="ap-xp-value" points="{{ $seriesChart['points'] }}" />
                @foreach($seriesChart['markers'] as $marker)
                    <circle class="ap-xp-marker" cx="{{ $marker['x'] }}" cy="{{ $marker['y'] }}" r="3.5">
                        <title>{{ $marker['label'] }} | {{ $marker['value'] }} XP</title>
                    </circle>
                @endforeach
            </svg>
            <div class="ap-line-dates">
                <span>{{ $activityBars[0]['label'] }}</span><span>{{ $activityBars[count($activityBars) - 1]['label'] }}</span>
            </div>
            <details class="ap-chart-data">
                <summary>{{ t('progress.chart_data') }}</summary>
                <table>
                    <thead>
                        <tr>
                            <th scope="col">{{ t('progress.chart_period_label') }}</th>
                            <th scope="col">XP</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($seriesChart['markers'] as $marker)
                            <tr>
                                <td>{{ $marker['label'] }}</td>
                                <td>{{ $marker['value'] }}</td>
                        </tr>@endforeach
                    </tbody>
                </table>
            </details>
        </section>
    @endif
    <section class="ap-progress-panel ap-insight" aria-labelledby="ap-habit-chart-heading">
        <h2 id="ap-habit-chart-heading">{{ t('progress.chart_habits') }}</h2>
        <p>{{ t($period === 'year' ? 'progress.chart_habits_month_hint' : 'progress.chart_habits_day_hint') }}</p>
        <div class="ap-heatmap {{ $period === 'year' ? 'is-year' : '' }}">
            @if($period !== 'year')
                @for($i = 1; $i < $start->dayOfWeekIso; $i++)<span aria-hidden="true"></span>@endfor
            @endif
            @foreach($seriesChart['habits'] as $cell)
                <div class="ap-heat-cell ap-heat-{{ $cell['intensity'] }} {{ $cell['future'] ? 'is-future' : '' }}"
                    title="{{ $cell['fullLabel'] }} | {{ $cell['future'] ? t('progress.chart_future') : $cell['value'] }}">
                    <span>{{ $cell['label'] }}</span><strong>{{ $cell['future'] ? '–' : $cell['value'] }}</strong><span
                        class="visually-hidden">{{ $cell['fullLabel'] }}{{ $cell['future'] ? ' | ' . t('progress.chart_future') : '' }}</span>
                </div>
            @endforeach
        </div>
        <p class="ap-progress-footnote">{{ t('progress.chart_heat_hint') }}</p>
    </section>
</div>