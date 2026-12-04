<section class="admin-panel admin-stats-panel" aria-labelledby="{{ $headingId }}">
    <div class="admin-section-heading">
        <h2 id="{{ $headingId }}">{{ t($headingKey) }}</h2>
        @isset($noteKey)
            @include('admin.gamification.statistics.info', ['message' => t($noteKey)])
        @endisset
    </div>
    <div class="table-responsive">
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ t('gamification.coin_rewards.activity') }}</th>
                    <th scope="col" class="text-end">{{ t('admin.gamification_stats.entries') }}</th>
                    <th scope="col" class="text-end">{{ t($valueLabel) }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($rows as $row)
                    <tr>
                        <td>{{ t('admin.gamification_stats.activity.' . ($row->type ?? 'unknown'), $row->type ?? t('admin.gamification_stats.activity.unknown')) }}
                        </td>
                        <td class="text-end">{{ $number($row->entries) }}</td>
                        <td class="text-end">{{ $number($row->total) }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="3" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</section>