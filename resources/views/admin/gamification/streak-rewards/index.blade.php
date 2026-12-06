@extends('layouts.admin')

@section('content')
    <section class="admin-game admin-reward-config" aria-labelledby="streak-rewards-title">
        <header class="admin-page-heading admin-create-heading">
            <h1 class="admin-title" id="streak-rewards-title">{{ t('admin.reward_admin.streak') }}</h1>
            <div class="admin-page-actions admin-create-actions">
                <a class="btn btn-primary"
                    href="{{ route('admin.gamification.streak-rewards.create', app()->getLocale()) }}">
                    <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" />
                    {{ t('button.add_new') }}
                </a>
            </div>
        </header>
        @include('admin.gamification.statistics.bonuses')
        <section class="admin-game__panel admin-reward-config__panel">
            <div class="table-responsive">
                <table class="table admin-game__table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('admin.consistency.streak_days') }}</th>
                            <th scope="col">{{ t('admin.gamification_stats.xp_value') }}</th>
                            <th scope="col">{{ t('profile.coins') }}</th>
                            <th scope="col">{{ t('admin.consistency.status') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rewards as $reward)
                            <tr>
                                <td>{{ $reward['day'] }}</td>
                                <td>{{ $reward['xp'] }}</td>
                                <td>{{ $reward['coins'] }}</td>
                                <td><span
                                        class="admin-status {{ $reward['bonus']->active ? 'is-active' : 'is-inactive' }}">{{ t($reward['bonus']->active ? 'admin.consistency.active' : 'admin.consistency.inactive') }}</span>
                                </td>
                                <td class="text-end"><a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('admin.gamification.streak-rewards.edit', ['locale' => app()->getLocale(), 'bonus' => $reward['bonus']->id]) }}">{{ t('button.edit') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection