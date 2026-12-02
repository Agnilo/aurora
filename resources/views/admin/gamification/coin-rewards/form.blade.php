@extends('layouts.admin')

@section('content')
    <div class="container py-4">
        <h1 class="fw-bold mb-4" id="coin-reward-title">{{ t('button.edit') }} |
            {{ t('gamification.coin_rewards.' . $activity) }}</h1>

        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST"
                    action="{{ route('admin.gamification.coin-rewards.activity.update', ['locale' => app()->getLocale(), 'activity' => $activity]) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3">
                        <label class="form-label"
                            for="coin-reward-activity">{{ t('gamification.coin_rewards.activity') }}</label>
                        <input class="form-control" id="coin-reward-activity"
                            value="{{ t('gamification.coin_rewards.' . $activity) }}" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="form-label" for="coin-reward-amount">{{ t('profile.coins') }}</label>
                        <input class="form-control @error('coins') is-invalid @enderror" id="coin-reward-amount"
                            name="coins" type="number" min="0" max="10000" step="1" required
                            value="{{ is_scalar(old('coins', $coins)) ? old('coins', $coins) : '' }}">
                        @error('coins')
                        <div class="invalid-feedback">{{ $message }}</div> @enderror
                        <div class="form-text">{{ t('gamification.coin_rewards.future_only') }}</div>
                    </div>
                    <div class="d-flex justify-content-between align-items-center gap-2">
                        <a class="btn btn-outline-secondary"
                            href="{{ route('admin.gamification.coin-rewards.edit', ['locale' => app()->getLocale()]) }}">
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