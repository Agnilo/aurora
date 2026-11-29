@extends('layouts.admin')
@section('content')
    <div class="container py-4">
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
                    <div class="d-flex justify-content-between">
                        <a href="{{ route('admin.gamification.badges.index', app()->getLocale()) }}"
                            class="btn btn-outline-secondary"><x-lucide-arrow-left class="aurora-icon" width="20"
                                height="20" aria-hidden="true" focusable="false" /> {{ t('preferences.ui.back') }}</a>
                        <button class="btn btn-primary" type="submit">{{ t('button.save') }}</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection