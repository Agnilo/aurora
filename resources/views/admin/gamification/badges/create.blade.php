@extends('layouts.admin')
@section('content')
    <div class="container py-4">
        <h1 class="fw-bold mb-4">{{ t('admin.game_overview.add_badge') }}</h1>
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" action="{{ route('admin.gamification.badges.store', app()->getLocale()) }}"
                    enctype="multipart/form-data">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label" for="badge-category">{{ t('admin.consistency.category') }}</label>
                        <select id="badge-category" name="badge_category_id"
                            class="form-select @error('badge_category_id') is-invalid @enderror" required>
                            <option value="">{{ t('admin.consistency.choose') }}</option>
                            @foreach($categories as $category)
                                <option value="{{ $category->id }}" data-key="{{ $category->key }}"
                                    @selected(old('badge_category_id') == $category->id)>
                                    {{ t('gamification.' . $category->label) }}</option>
                            @endforeach
                        </select>
                        @error('badge_category_id')
                        <div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    @include('admin.gamification.badges.fields', ['badge' => null])
                    <div class="mb-4">
                        @foreach(\App\Services\BadgeRules::CATEGORIES as $categoryKey)
                            @include('admin.gamification.badges.condition', ['categoryKey' => $categoryKey, 'badge' => null, 'dynamic' => true])
                        @endforeach
                    </div>
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.gamification.badges.index', app()->getLocale()) }}"
                            class="btn btn-outline-secondary"><x-lucide-arrow-left class="aurora-icon" width="20"
                                height="20" aria-hidden="true" focusable="false" /> {{ t('preferences.ui.back') }}</a>
                        <button class="btn btn-primary" type="submit">{{ t('button.create') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const select = document.getElementById('badge-category');
            const fields = document.querySelectorAll('.condition-field');
            function sync() {
                const key = select.selectedOptions[0]?.dataset.key;
                fields.forEach(field => {
                    const active = field.dataset.category === key;
                    field.classList.toggle('d-none', !active);
                    field.querySelectorAll('input, select').forEach(input => { input.disabled = !active; input.required = active; });
                });
            }
            select.addEventListener('change', sync);
            sync();
        });
    </script>
@endsection