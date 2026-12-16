@extends('admin.translation-groups.layout')

@section('translations-content')
    <div class="admin-panel">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th scope="col">{{ t('admin.consistency.key') }}</th>
                        <th scope="col">{{ t('group.group.group') }}</th>
                        <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($groups as $grp)
                                    <tr>
                                        <td><code>{{ $grp->key }}</code></td>
                                        <td>{{ $grp->label() }}</td>
                                        <td class="text-end">
                                            <div class="admin-table-actions">
                                                <a href="{{ route('admin.translation-groups.edit', [
                            'locale' => app()->getLocale(),
                            'translation_group' => $grp->id
                        ]) }}" class="btn btn-sm btn-outline-primary text-nowrap">
                                                    {{ t('button.edit') }}
                                                </a>
                                                @if($grp->key === 'group' || $grp->translations_count > 0)
                                                    <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled>
                                                        {{ t('button.delete') }}
                                                    </button>
                                                    <button type="button" class="btn btn-sm border-0 bg-transparent text-muted p-1 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                        data-admin-stats-info data-bs-toggle="tooltip" data-bs-placement="top"
                                                        title="{{ t('admin.group_not_empty') }}" aria-label="{{ t('admin.group_not_empty') }}">
                                                        <x-lucide-info width="14" height="14" aria-hidden="true" />
                                                    </button>
                                                @else
                                                <form action="{{ route('admin.translation-groups.destroy', [
                            'locale' => app()->getLocale(),
                            'translation_group' => $grp->id
                        ]) }}" method="POST" class="m-0" data-confirm="{{ t('dashboard.confirm_delete') }}"
                                                    data-aurora-confirm-delete>
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="btn btn-sm btn-outline-danger text-nowrap">
                                                        {{ t('button.delete') }}
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                    @empty
                        <tr>
                            <td colspan="3" class="admin-empty">{{ t('admin.consistency.no_translation_groups') }}</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    @include('admin.partials.confirm-dialog')
@endsection