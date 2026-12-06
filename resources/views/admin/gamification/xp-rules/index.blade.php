@extends('layouts.admin')

@section('content')
    <section class="admin-game admin-reward-config" aria-labelledby="xp-rules-title">
        <header class="admin-game__header">
            <h1 class="admin-title" id="xp-rules-title">{{ t('admin.ui.xp_rules') }}</h1>
        </header>
        @include('admin.gamification.statistics.xp')
        <section class="admin-game__panel admin-reward-config__panel" aria-labelledby="xp-system-title">
            <div class="admin-game__panel-heading admin-reward-config__heading">
                <h2 id="xp-system-title">{{ t('admin.reward_admin.system') }}</h2>
                @include('admin.gamification.statistics.info', ['message' => t('admin.reward_admin.system_hint')])
            </div>
            <div class="table-responsive">
                <table class="table admin-game__table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('admin.reward_admin.difficulty') }}</th>
                            <th scope="col">{{ t('admin.gamification_stats.xp_value') }}</th>
                            <th scope="col">{{ t('admin.consistency.status') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $rule)
                            <tr>
                                <td>{{ t('goals.form.difficulty.' . str_replace('task_difficulty_', '', $rule->key)) }}</td>
                                <td>{{ $rule->xp }}</td>
                                <td><span
                                        class="admin-status {{ $rule->active ? 'is-active' : 'is-inactive' }}">{{ t($rule->active ? 'admin.consistency.active' : 'admin.consistency.inactive') }}</span>
                                </td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('admin.gamification.xp-rules.edit', ['locale' => app()->getLocale(), 'xp_rule' => $rule->id]) }}">{{ t('button.edit') }}</a>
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
        @include('admin.gamification.xp-rules.bonus-table', ['headingId' => 'xp-premiums-title', 'heading' => t('admin.reward_admin.premiums'), 'bonuses' => $premiums, 'premium' => true])
        @include('admin.gamification.xp-rules.bonus-table', ['headingId' => 'xp-manual-title', 'heading' => t('admin.reward_admin.manual'), 'bonuses' => $manualBonuses, 'premium' => false])
    </section>
@endsection