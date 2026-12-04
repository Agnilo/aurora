@extends('layouts.admin')

@section('content')
    <section class="admin-game" aria-labelledby="xp-rules-title">
        <header class="admin-game__header">
            <div>
                <h1 class="admin-title" id="xp-rules-title">{{ t('admin.ui.xp_rules') }}</h1>
            </div>
        </header>
        @include('admin.gamification.statistics.xp')
        <section class="admin-game__panel">
            <div class="table-responsive">
                <table class="table admin-game__table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">{{ t('admin.consistency.key') }}</th>
                            <th scope="col">{{ t('lookup.name') }}</th>
                            <th scope="col">{{ t('preferences.onboarding.ui.task_xp') }}</th>
                            <th scope="col">{{ t('admin.consistency.status') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($rules as $rule)
                            <tr>
                                <td><code>{{ $rule->key }}</code></td>
                                <td>{{ $rule->label }}</td>
                                <td>{{ $rule->xp }}</td>
                                <td>{{ t($rule->active ? 'admin.consistency.active' : 'admin.consistency.inactive') }}</td>
                                <td class="text-end">
                                    <a class="btn btn-sm btn-outline-primary"
                                        href="{{ route('admin.gamification.xp-rules.edit', ['locale' => app()->getLocale(), 'xp_rule' => $rule->id]) }}">{{ t('button.edit') }}</a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">{{ t('admin.consistency.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    </section>
@endsection