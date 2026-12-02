@extends('layouts.admin')

@section('content')
    <div class="container py-4">
        <h1 class="fw-bold mb-4" id="xp-rule-title">{{ t('button.edit') }} | {{ $rule->label }}</h1>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST"
                    action="{{ route('admin.gamification.xp-rules.update', ['locale' => app()->getLocale(), 'xp_rule' => $rule->id]) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label" for="xp-rule-key">{{ t('admin.consistency.key') }}</label>
                        <input class="form-control" id="xp-rule-key" value="{{ $rule->key }}" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="xp-rule-label">{{ t('lookup.name') }}</label>
                        <input class="form-control @error('label') is-invalid @enderror" id="xp-rule-label" name="label"
                            maxlength="255" required
                            value="{{ is_scalar(old('label', $rule->label)) ? old('label', $rule->label) : '' }}">
                        @error('label')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-3">
                        <label class="form-label" for="xp-rule-amount">{{ t('preferences.onboarding.ui.task_xp') }}</label>
                        <input class="form-control @error('xp') is-invalid @enderror" id="xp-rule-amount" name="xp"
                            type="number" min="0" max="100000" step="1" required
                            value="{{ is_scalar(old('xp', $rule->xp)) ? old('xp', $rule->xp) : '' }}">
                        @error('xp')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="xp-rule-active">{{ t('admin.consistency.status') }}</label>
                        <select class="form-select @error('active') is-invalid @enderror" id="xp-rule-active" name="active"
                            required>
                            <option value="1" @selected((bool) old('active', $rule->active))>
                                {{ t('admin.consistency.active') }}</option>
                            <option value="0" @selected(!(bool) old('active', $rule->active))>
                                {{ t('admin.consistency.inactive') }}</option>
                        </select>
                        @error('active')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <a class="btn btn-outline-secondary"
                            href="{{ route('admin.gamification.xp-rules.index', ['locale' => app()->getLocale()]) }}">
                            <x-lucide-arrow-left class="aurora-icon" width="20" height="20" aria-hidden="true"
                                focusable="false" />
                            {{ t('preferences.ui.back') }}
                        </a>
                        <button class="btn btn-primary" type="submit">{{ t('button.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection