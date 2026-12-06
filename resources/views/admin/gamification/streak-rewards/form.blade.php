@extends('layouts.admin')

@section('content')
    <div class="reward-admin-editor">
        <h1 class="admin-title mb-4">{{ t($bonus ? 'button.edit' : 'button.add_new') }} |
            {{ t('admin.reward_admin.streak') }}
        </h1>
        <div class="admin-form-card">
            <form method="POST"
                action="{{ $bonus ? route('admin.gamification.streak-rewards.update', ['locale' => app()->getLocale(), 'bonus' => $bonus->id]) : route('admin.gamification.streak-rewards.store', app()->getLocale()) }}">
                @csrf
                @if($bonus) @method('PUT') @endif
                @if($bonus)
                    <div class="mb-3">
                        <label class="form-label" for="streak-reward-key">{{ t('admin.consistency.key') }}</label>
                        <input class="form-control" id="streak-reward-key" value="{{ $bonus->key }}" disabled>
                    </div>
                @endif
                <div class="mb-3">
                    <label class="form-label" for="streak-reward-days">{{ t('admin.consistency.streak_days') }}</label>
                    @if($bonus)
                        <input class="form-control" id="streak-reward-days" value="{{ $day }}" disabled>
                    @else
                        <input class="form-control @error('streak_days') is-invalid @enderror" id="streak-reward-days"
                            name="streak_days" type="number" min="1" max="65535" step="1" required
                            value="{{ old('streak_days') }}">
                    @endif
                    @error('streak_days')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="streak-reward-xp">{{ t('admin.gamification_stats.xp_value') }}</label>
                    <input class="form-control @error('xp') is-invalid @enderror" id="streak-reward-xp" name="xp"
                        type="number" min="0" max="999999" step="1" required value="{{ old('xp', $xp) }}">
                    @error('xp')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-3">
                    <label class="form-label" for="streak-reward-coins">{{ t('profile.coins') }}</label>
                    <input class="form-control @error('coins') is-invalid @enderror" id="streak-reward-coins" name="coins"
                        type="number" min="0" max="10000" step="1" required value="{{ old('coins', $coins) }}">
                    @error('coins')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                </div>
                <div class="mb-4">
                    <label class="form-label" for="streak-reward-active">{{ t('admin.consistency.status') }}</label>
                    <select class="form-select @error('active') is-invalid @enderror" id="streak-reward-active"
                        name="active" required>
                        <option value="1" @selected((bool) old('active', $bonus->active ?? true))>
                            {{ t('admin.consistency.active') }}
                        </option>
                        <option value="0" @selected(!(bool) old('active', $bonus->active ?? true))>
                            {{ t('admin.consistency.inactive') }}
                        </option>
                    </select>
                    @error('active')
                    <div class="invalid-feedback">{{ $message }}</div>@enderror
                    <div class="form-text">{{ t('gamification.coin_rewards.future_only') }}</div>
                </div>
                <div class="reward-admin-actions">
                    <button class="btn btn-primary" type="submit">{{ t('button.save') }}</button>
                    <a class="btn btn-outline-secondary"
                        href="{{ route('admin.gamification.streak-rewards.index', app()->getLocale()) }}">{{ t('button.cancel') }}</a>
                </div>
            </form>
        </div>
    </div>
@endsection