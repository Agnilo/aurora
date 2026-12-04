@extends('layouts.admin')

@section('content')
    <section class="admin-game" aria-labelledby="coin-reward-title">
        <header class="admin-game__header">
            <div>
                <h1 class="admin-title" id="coin-reward-title">{{ t('gamification.coin_rewards.title') }}</h1>

            </div>
        </header>
        @include('admin.gamification.statistics.coins')
        <section class="admin-game__panel">
            <div class="table-responsive">
                <table class="table admin-game__table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('admin.consistency.key') }}</th>
                            <th scope="col">{{ t('gamification.coin_rewards.activity') }}</th>
                            <th scope="col">{{ t('profile.coins') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($types as $type)
                            @if(array_key_exists($type, $settings))
                                <tr>
                                    <td><code>{{ $type }}</code></td>
                                    <td>{{ t('gamification.coin_rewards.' . $type) }}</td>
                                    <td>{{ $settings[$type] }}</td>
                                    <td class="text-end">
                                        <a class="btn btn-sm btn-outline-primary"
                                            href="{{ route('admin.gamification.coin-rewards.activity.edit', ['locale' => app()->getLocale(), 'activity' => $type]) }}">{{ t('button.edit') }}</a>
                                    </td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection