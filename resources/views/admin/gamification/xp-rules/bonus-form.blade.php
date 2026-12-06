@extends('layouts.admin')

@section('content')
    <div class="reward-admin-editor">
        <h1 class="admin-title mb-4">{{ t('button.edit') }} | {{ t('gamification.bonus.' . $bonus->key) }}</h1>
        <div class="admin-form-card">
            <form method="POST"
                action="{{ route('admin.gamification.xp-rules.bonus.update', ['locale' => app()->getLocale(), 'bonus' => $bonus->id]) }}">
                @csrf
                @method('PUT')
                <div class="mb-3">
                    <label class="form-label" for="xp-bonus-key">{{ t('admin.consistency.key') }}</label>
                    <input class="form-control" id="xp-bonus-key" value="{{ $bonus->key }}" disabled>
                </div>
                <div class="mb-3">
                    <label class="form-label" for="xp-bonus-value">{{ t('admin.consistency.value') }}
                        ({{ $percentage ? '%' : ($bonus->type === 'flat' ? 'XP' : '×') }})</label>
                    <input class="form-control @error('value') is-invalid @enderror" id="xp-bonus-value" name="value"
                        type="number" min="{{ $percentage ? -100 : 0 }}" max="{{ $percentage ? 99999899 : 999999.99 }}"
                        step="0.01" required
                        value="{{ old('value', $percentage ? round(($bonus->value - 1) * 100, 2) : $bonus->value) }}">
                    @error('value')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label class="form-label" for="xp-bonus-active">{{ t('admin.consistency.status') }}</label>
                    <select class="form-select" id="xp-bonus-active" name="active" required>
                        <option value="1" @selected((bool) old('active', $bonus->active))>
                            {{ t('admin.consistency.active') }}
                        </option>
                        <option value="0" @selected(!(bool) old('active', $bonus->active))>
                            {{ t('admin.consistency.inactive') }}
                        </option>
                    </select>
                    @error('active')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="reward-admin-actions">
                    <button class="btn btn-primary" type="submit">{{ t('button.save') }}</button>
                    <a class="btn btn-outline-secondary"
                        href="{{ route('admin.gamification.xp-rules.index', app()->getLocale()) }}">{{ t('button.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection