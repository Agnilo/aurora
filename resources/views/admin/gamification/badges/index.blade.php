@extends('layouts.admin')

@section('content')
    @php
        $locale = app()->getLocale();
        $indexUrl = route('admin.gamification.badges.index', ['locale' => $locale]);
        $sortLink = fn($column) => route('admin.gamification.badges.index', array_merge($filters, [
            'locale' => $locale,
            'sort' => $column,
            'direction' => $sort === $column && $direction === 'asc' ? 'desc' : 'asc',
        ]));
    @endphp
    <div class="admin-mascot-list">
        <div class="admin-page-heading">
            <h1 class="admin-title">{{ t('admin.consistency.badges') }}</h1>
        </div>
        <div class="admin-page-actions mb-3">
            <a href="{{ route('admin.gamification.badges.create', ['locale' => $locale]) }}" class="btn btn-primary">
                <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" /> {{ t('button.add_new') }}
            </a>
        </div>

        <form method="GET" action="{{ $indexUrl }}"
            class="admin-no-surface admin-mascot-status-filter d-flex flex-wrap align-items-end gap-2 mb-3 w-100">
            <div class="admin-mascot-status-field">
                <label for="badge-search" class="form-label">{{ t('button.search') }}</label>
                <input id="badge-search" class="form-control" type="search" name="q" value="{{ $filters['q'] ?? '' }}"
                    maxlength="150" placeholder="{{ t('badges.admin_search_hint') }}">
            </div>
            <div class="admin-mascot-status-field">
                <label for="badge-category-filter" class="form-label">{{ t('admin.consistency.category') }}</label>
                <select id="badge-category-filter" name="category" class="form-select">
                    <option value="">{{ t('mascot.admin.all') }}</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" @selected((string) ($filters['category'] ?? '') === (string) $category->id)>{{ t('gamification.' . $category->label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-mascot-status-field">
                <label for="badge-status-filter" class="form-label">{{ t('mascot.admin.status') }}</label>
                <select id="badge-status-filter" name="status" class="form-select">
                    <option value="">{{ t('mascot.admin.all') }}</option>
                    <option value="published" @selected(($filters['status'] ?? '') === 'published')>
                        {{ t('mascot.admin.published') }}</option>
                    <option value="draft" @selected(($filters['status'] ?? '') === 'draft')>{{ t('mascot.admin.draft') }}
                    </option>
                </select>
            </div>
            <input type="hidden" name="per_page" value="{{ $badges->perPage() }}">
            <input type="hidden" name="sort" value="{{ $sort }}">
            <input type="hidden" name="direction" value="{{ $direction }}">
            <button type="submit" class="btn btn-outline-secondary">{{ t('mascot.admin.apply_filters') }}</button>
            <a href="{{ $indexUrl }}" class="btn btn-outline-secondary">{{ t('badges.admin_reset') }}</a>
        </form>

        <form id="badge-bulk-form" method="POST"
            action="{{ route('admin.gamification.badges.bulk', ['locale' => $locale]) }}"
            class="admin-panel admin-mascot-bulkbar d-none flex-wrap align-items-center justify-content-between gap-2 mb-3 w-100 p-3"
            data-badge-bulk data-total="{{ $badges->total() }}" data-protected-count="{{ $protectedCount }}"
            data-delete-confirm="{{ t('badges.admin_confirm_delete') }}"
            data-draft-confirm="{{ t('badges.admin_confirm_draft') }}"
            data-publish-confirm="{{ t('badges.admin_confirm_publish') }}">
            @csrf
            @foreach($filters as $field => $value)
                @if($value !== null)<input type="hidden" name="{{ $field }}" value="{{ $value }}">@endif
            @endforeach
            <input type="hidden" name="selection" value="page" data-selection-scope>
            <input type="hidden" name="expected_count" value="{{ $badges->total() }}">
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <strong>{{ t('mascot.admin.selected') }}: <span data-selected-count aria-live="polite">0</span></strong>
                <select class="form-select w-auto" name="action" aria-label="{{ t('mascot.admin.bulk_action') }}"
                    data-bulk-action required>
                    <option value="">{{ t('mascot.admin.bulk_action') }}</option>
                    <option value="publish">{{ t('mascot.admin.bulk_publish') }}</option>
                    <option value="draft">{{ t('mascot.admin.bulk_draft') }}</option>
                    <option value="delete">{{ t('button.delete') }}</option>
                </select>
                <button type="submit" class="btn btn-primary" data-bulk-submit
                    disabled>{{ t('mascot.admin.apply') }}</button>
            </div>
            <div class="d-flex align-items-center gap-2 flex-wrap">
                @if($badges->total() > $badges->count())
                    <button type="button" class="btn btn-outline-secondary btn-sm" data-select-filtered
                        aria-pressed="false">{{ t('badges.admin_select_filtered', ['count' => $badges->total()]) }}</button>
                @endif
                <button type="button" class="btn btn-outline-secondary btn-sm" data-clear-selection
                    disabled>{{ t('mascot.admin.clear_selection') }}</button>
            </div>
            <p class="w-100 mb-0 small text-danger" data-bulk-blocked role="status" hidden>
                {{ t('badges.admin_delete_used') }}</p>
        </form>

        <div class="admin-panel admin-mascot-catalog">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" style="width: 44px"><input class="form-check-input m-0" type="checkbox"
                                    data-select-page aria-label="{{ t('badges.admin_select_page') }}"
                                    title="{{ t('badges.admin_select_page') }}"></th>
                            <th scope="col" class="text-center" style="width: 72px">{{ t('admin.consistency.icon') }}</th>
                            @foreach(['name' => 'admin.consistency.name', 'key' => 'admin.consistency.key'] as $column => $label)
                                <th scope="col" @if($sort === $column)
                                aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                    <a class="text-reset text-decoration-none d-inline-flex align-items-center gap-1"
                                        href="{{ $sortLink($column) }}">
                                        {{ t($label) }}
                                        @if($sort === $column)
                                            <x-dynamic-component :component="$direction === 'asc' ? 'lucide-chevron-up' : 'lucide-chevron-down'" width="14" height="14" aria-hidden="true" />
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th scope="col">{{ t('admin.consistency.category') }}</th>
                            @foreach(['active' => 'mascot.admin.status'] as $column => $label)
                                <th scope="col" @if($sort === $column)
                                aria-sort="{{ $direction === 'asc' ? 'ascending' : 'descending' }}" @endif>
                                    <a class="text-reset text-decoration-none d-inline-flex align-items-center gap-1"
                                        href="{{ $sortLink($column) }}">
                                        {{ t($label) }}
                                        @if($sort === $column)
                                            <x-dynamic-component :component="$direction === 'asc' ? 'lucide-chevron-up' : 'lucide-chevron-down'" width="14" height="14" aria-hidden="true" />
                                        @endif
                                    </a>
                                </th>
                            @endforeach
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($badges as $badge)
                            @php
                                $cannotDelete = $badge->users_count > 0;
                            @endphp
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $badge->id }}" form="badge-bulk-form"
                                        class="form-check-input m-0" data-item-check
                                        data-cannot-delete="{{ $cannotDelete ? 'true' : 'false' }}"
                                        aria-label="{{ $badge->translated_name }}"></td>
                                <td class="text-center">
                                    @if($badge->icon_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($badge->icon_path))
                                        <img src="{{ asset('storage/' . $badge->icon_path) }}" alt="" width="40" height="40"
                                            class="rounded" style="object-fit:contain" loading="lazy">
                                    @else
                                        <x-lucide-medal class="aurora-icon text-muted" width="24" height="24" aria-hidden="true" />
                                    @endif
                                </td>
                                <td><strong>{{ $badge->translated_name }}</strong></td>
                                <td><code>{{ $badge->key }}</code></td>
                                <td>
                                    {{ $badge->category ? t('gamification.' . $badge->category->label) : '—' }}
                                    @if($badge->category && !$badge->category->active)
                                    <div class="small text-muted">{{ t('badges.admin_category_inactive') }}</div>@endif
                                </td>
                                <td><span
                                        class="admin-status {{ $badge->active ? 'is-active' : 'is-inactive' }}">{{ t($badge->active ? 'mascot.admin.published' : 'mascot.admin.draft') }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="admin-table-actions">
                                        <a href="{{ route('admin.gamification.badges.edit', ['locale' => $locale, 'badge' => $badge->id]) }}"
                                            class="btn btn-sm btn-outline-primary text-nowrap">{{ t('button.edit') }}</a>
                                        @if($cannotDelete)
                                            <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled
                                                aria-describedby="badge-delete-info-{{ $badge->id }}">{{ t('button.delete') }}</button>
                                            <button type="button" id="badge-delete-info-{{ $badge->id }}"
                                                class="btn btn-sm border-0 bg-transparent text-muted p-1 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                data-badge-delete-info data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="{{ t('badges.admin_delete_used') }}"
                                                aria-label="{{ t('badges.admin_delete_used') }}">
                                                <x-lucide-info width="14" height="14" aria-hidden="true" />
                                            </button>
                                        @else
                                            <form method="POST" class="m-0"
                                                action="{{ route('admin.gamification.badges.destroy', ['locale' => $locale, 'badge' => $badge->id]) }}"
                                                data-aurora-confirm-delete
                                                data-confirm="{{ t('admin.consistency.delete_badge_confirm') }}">
                                                @csrf @method('DELETE')
                                                <button type="submit"
                                                    class="btn btn-sm btn-outline-danger text-nowrap">{{ t('button.delete') }}</button>
                                            </form>
                                            <span
                                                class="btn btn-sm border-0 p-1 d-inline-flex align-items-center justify-content-center flex-shrink-0 invisible"
                                                aria-hidden="true">
                                                <x-lucide-info width="14" height="14" aria-hidden="true" />
                                            </span>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="admin-empty">{{ t('admin.consistency.no_records') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="admin-mascot-pagination d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
            <form method="GET" action="{{ $indexUrl }}"
                class="admin-no-surface d-flex flex-nowrap align-items-center gap-2 mb-0">
                @foreach($filters as $field => $value)
                    @if($field !== 'per_page' && $value !== null)<input type="hidden" name="{{ $field }}"
                    value="{{ $value }}">@endif
                @endforeach
                <label for="badge-page-size" class="small text-nowrap mb-0">{{ t('mascot.admin.per_page') }}</label>
                <select id="badge-page-size" name="per_page" class="form-select form-select-sm w-auto"
                    onchange="this.form.requestSubmit()">
                    @foreach([10, 25, 50, 100] as $size)
                        <option value="{{ $size }}" @selected($badges->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <span
                    class="small text-nowrap text-muted">{{ t('badges.admin_total', ['count' => $badges->total()]) }}</span>
            </form>
            <div class="ms-auto">@include('admin.translations.pagination', ['keyPage' => $badges])</div>
        </div>
    </div>
@endsection

@section('scripts')
    @include('admin.partials.confirm-dialog')
    <script>
        (() => {
            document.querySelectorAll('[data-badge-delete-info]').forEach(element => {
                if (window.bootstrap?.Tooltip) {
                    bootstrap.Tooltip.getOrCreateInstance(element, { container: 'body', trigger: 'hover focus' });
                }
            });
            const form = document.querySelector('[data-badge-bulk]');
            if (!form) return;
            const checks = [...document.querySelectorAll('[data-item-check]')];
            const all = document.querySelector('[data-select-page]');
            const count = form.querySelector('[data-selected-count]');
            const scope = form.querySelector('[data-selection-scope]');
            const action = form.querySelector('[data-bulk-action]');
            const submit = form.querySelector('[data-bulk-submit]');
            const clear = form.querySelector('[data-clear-selection]');
            const selectFiltered = form.querySelector('[data-select-filtered]');
            const blocked = form.querySelector('[data-bulk-blocked]');
            let submitting = false;
            let confirming = false;
            const sync = () => {
                const filtered = scope.value === 'filtered';
                const selected = filtered ? Number(form.dataset.total) : checks.filter(check => check.checked).length;
                form.classList.toggle('d-none', selected === 0);
                form.classList.toggle('d-flex', selected > 0);
                count.textContent = String(selected);
                if (selected === 0) action.value = '';
                for (const check of checks) check.disabled = filtered;
                all.checked = filtered || (selected > 0 && selected === checks.length);
                all.indeterminate = !filtered && selected > 0 && selected < checks.length;
                all.disabled = !checks.length;
                if (selectFiltered) {
                    selectFiltered.setAttribute('aria-pressed', String(filtered));
                    selectFiltered.disabled = filtered;
                }
                const hasProtected = filtered ? Number(form.dataset.protectedCount) > 0 : checks.some(check => check.checked && check.dataset.cannotDelete === 'true');
                const blockedDelete = selected > 0 && action.value === 'delete' && hasProtected;
                blocked.hidden = !blockedDelete;
                submit.disabled = submitting || confirming || !selected || !action.value || blockedDelete;
                clear.disabled = !selected;
            };
            checks.forEach(check => check.addEventListener('change', sync));
            all.addEventListener('change', () => {
                scope.value = 'page';
                checks.forEach(check => { check.checked = all.checked; });
                sync();
            });
            selectFiltered?.addEventListener('click', () => {
                scope.value = 'filtered';
                checks.forEach(check => { check.checked = true; });
                sync();
            });
            clear.addEventListener('click', () => {
                scope.value = 'page';
                checks.forEach(check => { check.checked = false; });
                sync();
                all.focus();
            });
            action.addEventListener('change', sync);
            const signature = () => JSON.stringify([scope.value, action.value, checks.filter(check => check.checked).map(check => check.value)]);
            form.addEventListener('submit', async event => {
                event.preventDefault();
                sync();
                if (submit.disabled) return;
                const before = signature();
                const selectedAction = action.value;
                const message = { delete: form.dataset.deleteConfirm, draft: form.dataset.draftConfirm, publish: form.dataset.publishConfirm }[selectedAction];
                confirming = true;
                sync();
                let accepted = false;
                try {
                    accepted = await window.auroraAdminConfirm(message, { danger: selectedAction === 'delete' });
                } finally {
                    confirming = false;
                    sync();
                }
                if (!accepted || signature() !== before || submit.disabled || !form.reportValidity()) return;
                submitting = true;
                sync();
                HTMLFormElement.prototype.submit.call(form);
            });
            window.addEventListener('pageshow', () => { submitting = false; confirming = false; sync(); });
            sync();
        })();
    </script>
@endsection