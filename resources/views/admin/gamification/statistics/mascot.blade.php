@php
    $number = fn($value) => number_format($value, 0, ',', ' ');
    $share = fn($value) => $stats['users'] > 0 ? number_format($value / $stats['users'] * 100, 1, ',', ' ') . '%' : '—';
@endphp
<div class="admin-feature-stats admin-game--stats">
    @include('admin.gamification.statistics.metrics', ['metrics' => ['buyers' => $number($stats['buyers']), 'user_share' => $share($stats['buyers']), 'purchases' => $number($stats['purchaseCount']), 'spent' => $number($stats['coinsSpent']), 'purchases_recent' => $number($stats['purchaseCountRecent'])]])
    <section class="admin-panel admin-stats-panel" aria-labelledby="admin-mascot-title">
        <div class="admin-section-heading">
            <h2 id="admin-mascot-title">{{ t('admin.gamification_stats.mascot') }}</h2>
        </div>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">{{ t('admin.gamification_stats.top_items') }}</th>
                        <th scope="col">{{ t('mascot.admin.type') }}</th>
                        <th scope="col" class="text-end">{{ t('admin.gamification_stats.purchases') }}</th>
                        <th scope="col" class="text-end">{{ t('profile.coins') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($stats['topPurchases'] as $item)
                        <tr>
                            <td>{{ t($item->translation_key) }}</td>
                            <td>{{ t('mascot.slot.' . $item->slot) }}</td>
                            <td class="text-end">{{ $number($item->total) }}</td>
                            <td class="text-end">{{ $number($item->spent) }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>