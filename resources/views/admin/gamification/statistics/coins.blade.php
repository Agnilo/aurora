@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
@endphp
<div class="admin-feature-stats admin-game--stats">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['awarded' => $number($stats['coinsAwarded']), 'spent' => $number($stats['coinsSpent']), 'balance' => $number($stats['coinsBalance'])]])
    <div class="admin-feature-panels">
        <section class="admin-panel admin-stats-panel" aria-labelledby="admin-coins-title">
            <div class="admin-section-heading">
                <h2 id="admin-coins-title">{{ t('profile.coins') }}</h2>
                @include('admin.gamification.statistics.info', ['message' => t('admin.gamification_stats.coin_note')])
            </div>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('admin.gamification_stats.metric') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.gamification_stats.all_time') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.gamification_stats.last_30') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach(['awarded' => ['coinsAwarded', 'coinsAwardedRecent'], 'spent' => ['coinsSpent', 'coinsSpentRecent']] as $label => $keys)
                            <tr>
                                <td>{{ t('admin.gamification_stats.' . $label) }}</td>
                                <td class="text-end">{{ $number($stats[$keys[0]]) }}</td>
                                <td class="text-end">{{ $number($stats[$keys[1]]) }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td>{{ t('admin.gamification_stats.balance') }}</td>
                            <td class="text-end">{{ $number($stats['coinsBalance']) }}</td>
                            <td class="text-end">—</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </section>
        @include('admin.gamification.statistics.sources', ['headingId' => 'admin-coin-sources', 'headingKey' => 'admin.gamification_stats.coin_sources', 'valueLabel' => 'profile.coins', 'rows' => $stats['coinSources']])
    </div>
</div>