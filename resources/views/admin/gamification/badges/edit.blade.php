@extends('layouts.admin')
@section('content')
    <div class="reward-admin-editor">
        <h1 class="fw-bold mb-4">{{ t('admin.edit_badge') }}</h1>
        <div class="card shadow-sm">
            <div class="card-body">
                <form method="POST" enctype="multipart/form-data"
                    action="{{ route('admin.gamification.badges.update', ['locale' => app()->getLocale(), 'badge' => $badge->id]) }}">
                    @csrf
                    @method('PUT')
                    <div class="mb-3"><label class="form-label">{{ t('admin.consistency.key') }}</label><input
                            class="form-control" value="{{ $badge->key }}" disabled></div>
                    @include('admin.gamification.badges.fields', ['badge' => $badge])
                    @include('admin.gamification.badges.condition', ['categoryKey' => $badge->category?->key ?? '', 'badge' => $badge, 'dynamic' => false])
                    <div class="reward-admin-actions">
                        <button class="btn btn-primary" type="submit">{{ t('button.save') }}</button>
                        <a class="btn btn-outline-secondary" href="{{ route('admin.gamification.badges.index', app()->getLocale()) }}">{{ t('button.cancel') }}</a>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection