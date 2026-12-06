<section class="admin-game__panel admin-reward-config__panel" aria-labelledby="{{ $headingId }}">
    <div class="admin-game__panel-heading admin-reward-config__heading">
        <h2 id="{{ $headingId }}">{{ $heading }}</h2>
        @include('admin.gamification.statistics.info', ['message' => t($premium ? 'admin.reward_admin.premiums_hint' : 'admin.reward_admin.manual_hint')])
    </div>
    <div class="table-responsive">
        <table class="table admin-game__table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">{{ t('lookup.name') }}</th>
                    <th scope="col">{{ t('admin.consistency.value') }}</th>
                    <th scope="col">{{ t('admin.consistency.status') }}</th>
                    <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                </tr>
            </thead>
            <tbody>
                @forelse($bonuses as $bonus)
                    @php
                        $percent = $premium && $bonus->type === 'multiplier';
                        $amount = $percent ? round(($bonus->value - 1) * 100, 2) : $bonus->value;
                        $enabled = $bonus->active && (!$premium || ($bonus->bonusContext->active ?? false));
                    @endphp
                    <tr>
                        <td>{{ t('gamification.bonus.' . $bonus->key) }}</td>
                        <td>{{ $percent ? ($amount >= 0 ? '+' : '') . $amount . ' %' : ($bonus->type === 'flat' ? '+' . $amount . ' XP' : '×' . $amount) }}
                        </td>
                        <td><span
                                class="admin-status {{ $enabled ? 'is-active' : 'is-inactive' }}">{{ t($enabled ? 'admin.consistency.active' : 'admin.consistency.inactive') }}</span>
                        </td>
                        <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                                href="{{ route('admin.gamification.xp-rules.bonus.edit', ['locale' => app()->getLocale(), 'bonus' => $bonus->id]) }}">{{ t('button.edit') }}</a>
                        </td>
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