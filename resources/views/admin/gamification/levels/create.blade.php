@extends('layouts.admin')

@section('content')

    <div class="reward-admin-editor">

        <h1 class="fw-bold mb-4">{{ t('admin.add_level_range') }}</h1>

        <div class="card shadow-sm">
            <div class="card-body">

                <form method="POST" action="{{ route('admin.gamification.levels.store', app()->getLocale()) }}">
                    @csrf

                    {{-- LEVEL FROM --}}
                    <div class="mb-3">
                        <label class="form-label">{{ t('admin.level_from') }}</label>
                        <input type="number" name="level_from"
                            class="form-control @error('level_from') is-invalid @enderror" value="{{ old('level_from') }}"
                            min="1" required>

                        @error('level_from')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- LEVEL TO --}}
                    <div class="mb-3">
                        <label class="form-label">{{ t('admin.level_to') }}</label>
                        <input type="number" name="level_to" class="form-control @error('level_to') is-invalid @enderror"
                            value="{{ old('level_to') }}" min="1" max="10000" required>



                        @error('level_to')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- TITLE --}}
                    <div class="mb-3">
                        <label class="form-label">{{ t('admin.consistency.name') }}</label>
                        <input type="text" name="title" class="form-control @error('title') is-invalid @enderror"
                            value="{{ old('title') }}" required>

                        @error('title')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    {{-- XP --}}
                    <div class="mb-3">
                        <label class="form-label">{{ t('admin.game_overview.xp_required') }}</label>
                        <input type="number" name="xp_required" class="form-control" min="0"
                            value="{{ old('xp_required', 0) }}" required>
                    </div>

                    {{-- COINS --}}
                    <div class="mb-4">
                        <label class="form-label">{{ t('gamification.monetery_award') }}</label>
                        <input type="number" name="reward_coins" class="form-control" min="0"
                            value="{{ old('reward_coins', 0) }}" required>
                    </div>

                    {{-- ACTIONS --}}
                    <div class="reward-admin-actions">
                        <button type="submit" class="btn btn-primary">
                            {{ t('button.create') }}
                        </button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.gamification.levels.index', app()->getLocale()) }}">{{ t('button.cancel') }}</a>
                    </div>

                </form>

            </div>
        </div>

    </div>

@endsection