@extends('layouts.admin')
@section('content')
        <h1 class="admin-title">{{ t('dashboard.edit_language') }}: {{ $language->name }}</h1>
        <div class="admin-form-card">
                <form method="POST" action="{{ route('admin.languages.update', [app()->getLocale(), $language->id]) }}">
                        @csrf @method('PUT')
                        <div class="mb-3"><label class="form-label"
                                        for="language-code">{{ t('dashboard.language_code') }}</label><input id="language-code"
                                        type="text" name="code" value="{{ $language->code }}" class="form-control" required
                                        readonly></div>
                        <div class="mb-3"><label class="form-label"
                                        for="language-name">{{ t('dashboard.language_name') }}</label><input id="language-name"
                                        type="text" name="name" value="{{ old('name', $language->name) }}" class="form-control"
                                        required></div>
                        <div class="mb-3 form-check"><input type="hidden" name="is_active"
                                        value="{{ $language->isProtected() ? '1' : '0' }}"><input id="language-active"
                                        type="checkbox" name="is_active" class="form-check-input" value="1"
                                        @checked($language->isProtected() || old('is_active', $language->is_active))
                                        @disabled($language->isProtected())><label class="form-check-label"
                                        for="language-active">{{ t('dashboard.active') }}</label></div>
                        <div class="mb-3 form-check"><input type="hidden" name="is_default"
                                        value="{{ $language->is_default ? '1' : '0' }}"><input id="language-default"
                                        type="checkbox" name="is_default" class="form-check-input" value="1"
                                        @checked($language->is_default || old('is_default', false))
                                        @disabled($language->is_default)><label class="form-check-label"
                                        for="language-default">{{ t('dashboard.default') }}</label>
                        </div>
                        <div class="form-actions">
                                <button type="submit" class="btn btn-primary">{{ t('button.save') }}</button>
                                <a href="{{ route('admin.languages.index', app()->getLocale()) }}"
                                        class="btn btn-outline-secondary btn-secondary-action">{{ t('button.cancel') }}
                                </a>

                        </div>
                </form>
        </div>
@endsection