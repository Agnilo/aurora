@extends('layouts.app')
@section('title', t('profile.title') . ' | Aurora')
@section('content')
    @php
        $user = $user ?? auth()->user();
        $details = $details ?? $user->details;
        $activeTab = ($activeTab ?? 'details') === 'avatar' ? 'details' : ($activeTab ?? 'details');
        $tabs = [
            'details' => ['route' => 'profile.edit', 'label' => 'profile_settings.account'],
            'password' => ['route' => 'profile.password.form', 'label' => 'profile_settings.security'],
            'personalization' => ['route' => 'profile.personalization', 'label' => 'profile_settings.personalization'],
            'notifications' => ['route' => 'notifications.settings', 'label' => 'notifications.title'],
            'privacy' => ['route' => 'profile.privacy', 'label' => 'profile_settings.privacy'],
        ];
    @endphp
    <div class="container profile-page pr-settings-page">
        <header class="pr-heading">
            <div class="pr-avatar-wrap">
                <div class="pr-avatar" aria-hidden="true">
                    @if($details?->avatar)<img
                        src="{{ route('profile.media', ['locale' => app()->getLocale(), 'user' => $user->id, 'kind' => 'avatar']) }}"
                        alt="">
                    @else<span>{{ mb_substr($user->name, 0, 1) }}</span>@endif
                </div>
                <a class="pr-avatar-edit" data-page-skeleton="profile-avatar"
                    href="{{ route('profile.avatar', ['locale' => app()->getLocale()]) }}#pr-avatar-file"
                    aria-label="{{ t('profile.ui.edit_photo') }}"><x-lucide-pencil class="aurora-icon" width="13"
                        height="13" aria-hidden="true" /></a>
            </div>
            <div class="pr-identity">
                <h1>{{ t('profile.title') }}</h1>
                <p class="pr-handle">{{ $user->name }} @if($details?->handle) | {{ '@' . $details->handle }} @endif</p>
            </div>
            <a class="pr-public-link" data-page-skeleton="public-profile"
                href="{{ route('public.show', ['locale' => app()->getLocale(), 'user' => $user->id]) }}">{{ t('profile.ui.view_public') }}<x-lucide-arrow-up-right
                    class="aurora-icon" width="17" height="17" aria-hidden="true" /></a>
        </header>
        <section class="pr-panel pr-settings-panel">
            <nav class="pr-tabs" aria-label="{{ t('profile.title') }}">
                @foreach($tabs as $tab => $item)
                    @if(\Illuminate\Support\Facades\Route::has($item['route']))
                        <a data-page-skeleton="profile-{{ $tab }}"
                            href="{{ route($item['route'], ['locale' => app()->getLocale()]) }}"
                            class="pr-tab {{ $activeTab === $tab ? 'is-active' : '' }}" @if($activeTab === $tab) aria-current="page"
                            @endif>{{ t($item['label']) }}</a>
                    @endif
                @endforeach
            </nav>
            <div class="pr-settings-content">@yield('profile-content')</div>
        </section>
    </div>
@endsection