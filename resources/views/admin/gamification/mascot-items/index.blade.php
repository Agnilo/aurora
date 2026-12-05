@extends('layouts.admin')

@section('content')
    <div class="admin-mascot admin-mascot-list">
        <div class="admin-page-heading admin-create-heading">
            <h1 class="admin-title">{{ t('mascot.admin.title') }}</h1>
            <div class="admin-page-actions admin-create-actions">
                <a class="btn btn-outline-secondary"
                    href="{{ route('admin.gamification.mascot-items.defaults', ['locale' => app()->getLocale()]) }}">
                    <x-lucide-user-round width="16" height="16" aria-hidden="true" />
                    {{ t('mascot.character.defaults_title') }}
                </a>
                <a class="btn btn-primary"
                    href="{{ route('admin.gamification.mascot-items.create', ['locale' => app()->getLocale()]) }}">
                    <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" />
                    {{ t('button.add_new') }}
                </a>
            </div>
        </div>
        @include('admin.gamification.statistics.mascot')
        <form method="GET" action="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}"
            class="admin-no-surface admin-mascot-status-filter d-flex flex-wrap align-items-end gap-2 mb-3 w-100">
            <div class="admin-mascot-status-field">
                <label for="mascot-slot-filter" class="form-label">{{ t('mascot.admin.type') }}</label>
                <select id="mascot-slot-filter" name="slot" class="form-select">
                    @foreach(['' => 'mascot.admin.all', 'hair' => 'mascot.slot.hair', 'outfit' => 'mascot.slot.outfit', 'top' => 'mascot.slot.top', 'bottom' => 'mascot.slot.bottom', 'shoes' => 'mascot.slot.shoes', 'body' => 'mascot.slot.body', 'accessory' => 'mascot.slot.accessory', 'background' => 'mascot.slot.background', 'eye_color' => 'mascot.slot.eye_color', 'expression' => 'mascot.slot.expression', 'blush' => 'mascot.slot.blush'] as $slot => $label)
                        <option value="{{ $slot }}" @selected((string) request('slot', '') === $slot)>{{ t($label) }}</option>
                    @endforeach
                </select>
            </div>
            <div class="admin-mascot-status-field">
                <label for="mascot-status-filter" class="form-label">{{ t('mascot.admin.status') }}</label>
                <select id="mascot-status-filter" name="status" class="form-select">
                    <option value="">{{ t('mascot.admin.all') }}</option>
                    <option value="published" @selected(request('status') === 'published')>{{ t('mascot.admin.published') }}
                    </option>
                    <option value="draft" @selected(request('status') === 'draft')>{{ t('mascot.admin.draft') }}</option>
                </select>
            </div>
            <div class="admin-mascot-status-field">
                <label for="mascot-compatibility-filter" class="form-label">{{ t('mascot.admin.compatibility') }}</label>
                <select id="mascot-compatibility-filter" name="compatibility" class="form-select">
                    <option value="">{{ t('mascot.admin.all') }}</option>
                    @foreach(\App\Models\MascotItem::COMPATIBILITIES as $compatibility)
                        <option value="{{ $compatibility }}" @selected(request('compatibility') === $compatibility)>
                            {{ t('mascot.compatibility.' . $compatibility) }}
                        </option>
                    @endforeach
                </select>
            </div>
            <input type="hidden" name="per_page" value="{{ $items->perPage() }}">
            <button class="btn btn-outline-secondary" type="submit">{{ t('mascot.admin.apply_filters') }}</button>
            <a class="btn btn-outline-secondary"
                href="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}">{{ t('badges.admin_reset') }}</a>
        </form>
        <form id="mascot-bulk-form" method="POST"
            action="{{ route('admin.gamification.mascot-items.bulk', ['locale' => app()->getLocale()]) }}"
            class="admin-panel admin-mascot-bulkbar d-none flex-wrap align-items-center justify-content-between gap-2 mb-3 w-100 p-3"
            data-mascot-bulk data-delete-confirm="{{ t('mascot.admin.confirm_delete') }}"
            data-draft-confirm="{{ t('mascot.admin.confirm_draft') }}"
            data-price-confirm="{{ t('mascot.admin.confirm_price') }}">
            @csrf
            <div class="d-flex align-items-center gap-2 flex-wrap">
                <strong>{{ t('mascot.admin.selected') }}: <span data-selected-count aria-live="polite">0</span></strong>
                <select class="form-select w-auto" name="action" aria-label="{{ t('mascot.admin.bulk_action') }}"
                    data-bulk-action required>
                    <option value="">{{ t('mascot.admin.bulk_action') }}</option>
                    <option value="publish">{{ t('mascot.admin.bulk_publish') }}</option>
                    <option value="draft">{{ t('mascot.admin.bulk_draft') }}</option>
                    <option value="price">{{ t('mascot.admin.bulk_price') }}</option>
                    <option value="compatibility">{{ t('mascot.admin.bulk_compatibility') }}</option>
                    <option value="delete">{{ t('mascot.admin.delete') }}</option>
                </select>
                <div data-bulk-price hidden>
                    <input type="number" class="form-control admin-mascot-number" name="price" min="0" max="1000000"
                        step="1" placeholder="{{ t('mascot.admin.price') }}" aria-label="{{ t('mascot.admin.price') }}"
                        disabled>
                </div>
                <div data-bulk-compatibility hidden>
                    <select class="form-select w-auto" name="compatibility"
                        aria-label="{{ t('mascot.admin.compatibility') }}" disabled>
                        <option value="">{{ t('mascot.admin.compatibility') }}</option>
                        @foreach(\App\Models\MascotItem::COMPATIBILITIES as $compatibility)
                            <option value="{{ $compatibility }}">{{ t('mascot.compatibility.' . $compatibility) }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn-primary" type="submit" data-bulk-submit
                    disabled>{{ t('mascot.admin.apply') }}</button>
            </div>
            <button type="button" class="btn btn-outline-secondary btn-sm" data-clear-selection
                disabled>{{ t('mascot.admin.clear_selection') }}</button>
            <p class="w-100 mb-0 small text-danger" data-bulk-blocked role="status" hidden>
                {{ t('mascot.admin.delete_used') }}
            </p>
        </form>
        <div class="admin-panel admin-mascot-catalog">
            <div class="table-responsive">
                <table class="table table-hover mb-0 align-middle">
                    <thead>
                        <tr>
                            <th scope="col" class="admin-select-column"><input class="form-check-input m-0" type="checkbox"
                                    data-select-page aria-label="{{ t('mascot.admin.select_page') }}"
                                    title="{{ t('mascot.admin.select_page') }}"></th>
                            <th scope="col">{{ t('mascot.admin.item') }}</th>
                            <th scope="col">{{ t('mascot.admin.type') }}</th>
                            <th scope="col">{{ t('mascot.admin.compatibility') }}</th>
                            <th scope="col">{{ t('mascot.admin.price') }}</th>
                            <th scope="col">{{ t('mascot.admin.status') }}</th>
                            <th scope="col" class="text-end">{{ t('admin.consistency.actions') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php
                            $protectedDefaults = app(\App\Services\Admin\MascotItemAdminService::class)->protectedDefaultKeys();
                        @endphp
                        @forelse($items as $item)
                            @php
                                $protected = isset($protectedDefaults[$item->slot][$item->key]);
                                $cannotDelete = $protected || in_array((int) $item->id, $usedIds, true);
                                $deleteReason = $protected ? t('mascot.admin.default_protected') : t('errors.cannot_delete');
                            @endphp
                            <tr>
                                <td><input type="checkbox" name="ids[]" value="{{ $item->id }}" form="mascot-bulk-form"
                                        class="form-check-input m-0" data-item-check
                                        data-cannot-delete="{{ $cannotDelete ? 'true' : 'false' }}" @disabled($protected)
                                        aria-label="{{ t($item->translation_key) }}" @if($protected)
                                        title="{{ t('mascot.admin.default_protected') }}" @endif></td>
                                <td>
                                    <div class="admin-mascot-item">
                                        <span
                                            class="admin-mascot-thumb admin-mascot-thumb--{{ $item->slot }} {{ in_array($item->slot, ['eye_color', 'expression', 'blush'], true) ? 'admin-mascot-thumb--accessory' : '' }}"
                                            aria-hidden="true">
                                            @foreach($item->layers ?? [] as $path)
                                                <img src="{{ asset($path) }}" alt="" loading="lazy">
                                            @endforeach
                                        </span>
                                        <strong>{{ t($item->translation_key) }}</strong>
                                    </div>
                                </td>
                                <td>{{ t('mascot.slot.' . $item->slot) }}</td>
                                <td>{{ t('mascot.compatibility.' . $item->compatibility) }}</td>
                                <td><span class="admin-mascot-number">{{ $item->price }}</span></td>
                                <td><span
                                        class="admin-status {{ $item->active ? 'is-active' : 'is-inactive' }}">{{ t($item->active ? 'mascot.admin.published' : 'mascot.admin.draft') }}</span>
                                </td>
                                <td class="text-end">
                                    <div class="admin-table-actions">
                                        <a class="btn btn-sm btn-outline-primary text-nowrap"
                                            href="{{ route('admin.gamification.mascot-items.edit', ['locale' => app()->getLocale(), 'mascot_item' => $item->id]) }}">{{ t('button.edit') }}</a>
                                        @if($cannotDelete)
                                            <button type="button" class="btn btn-sm btn-outline-secondary text-nowrap" disabled
                                                aria-describedby="mascot-delete-info-{{ $item->id }}">{{ t('button.delete') }}</button>
                                            <button type="button" id="mascot-delete-info-{{ $item->id }}"
                                                class="btn btn-sm border-0 bg-transparent text-muted p-1 d-inline-flex align-items-center justify-content-center flex-shrink-0"
                                                data-mascot-delete-info data-bs-toggle="tooltip" data-bs-placement="top"
                                                title="{{ $deleteReason }}" aria-label="{{ $deleteReason }}">
                                                <x-lucide-info width="14" height="14" aria-hidden="true" />
                                            </button>
                                        @else
                                            <form method="POST" class="m-0"
                                                action="{{ route('admin.gamification.mascot-items.destroy', ['locale' => app()->getLocale(), 'mascot_item' => $item->id]) }}"
                                                data-aurora-confirm-delete data-confirm="{{ t('mascot.admin.confirm_delete') }}">
                                                @csrf
                                                @method('DELETE')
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
                                <td colspan="9" class="admin-empty">{{ t('mascot.admin.empty') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
        <div class="admin-mascot-pagination d-flex flex-wrap justify-content-between align-items-center gap-3 mt-4">
            <form method="GET"
                action="{{ route('admin.gamification.mascot-items.index', ['locale' => app()->getLocale()]) }}"
                class="admin-no-surface d-flex flex-nowrap align-items-center gap-2 mb-0">
                @foreach(request()->only('slot', 'status', 'compatibility') as $filterName => $filterValue)
                    <input type="hidden" name="{{ $filterName }}" value="{{ $filterValue }}">
                @endforeach
                <label for="mascot-page-size" class="small text-nowrap mb-0">{{ t('mascot.admin.per_page') }}</label>
                <select id="mascot-page-size" name="per_page" class="form-select form-select-sm w-auto"
                    data-admin-auto-submit>
                    @foreach([24, 48, 100] as $size)
                        <option value="{{ $size }}" @selected($items->perPage() === $size)>{{ $size }}</option>
                    @endforeach
                </select>
                <span
                    class="small text-nowrap text-muted">{{ t('badges.admin_total', ['count' => $items->total()]) }}</span>
            </form>
            <div class="ms-auto">@include('admin.translations.pagination', ['keyPage' => $items])</div>
        </div>
    </div>
    @include('admin.partials.confirm-dialog')
@endsection