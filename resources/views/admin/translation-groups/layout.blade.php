@extends('layouts.admin')

@section('content')

    <div class="w-100 px-4">

        {{-- PAGE HEADER --}}
        <div class="admin-page-heading admin-create-heading">

            <h1 class="admin-title">{{ t('dashboard.translation_groups') }}</h1>

            <div class="admin-page-actions admin-create-actions">

                <a href="{{ route('admin.translation-groups.create', app()->getLocale()) }}" class="btn btn-primary">
                    <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" focusable="false" />
                    {{ t('button.add_new') }}
                </a>

            </div>

        </div>

        {{-- INNER CONTENT --}}
        @yield('translations-content')

    </div>

@endsection