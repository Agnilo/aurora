@extends('layouts.app')
@section('title', t('notifications.title'))
@section('content')
    <div class="aurora-notifications-page">
        <div class="aurora-notifications-page-heading">
            <div>
                <h1>{{ t('notifications.title') }}</h1>
                <p>{{ t('notifications.subtitle') }}</p>
            </div>
            <a data-page-skeleton="profile-notifications"
                href="{{ route('notifications.settings', ['locale' => app()->getLocale()]) }}"
                class="aurora-notifications-secondary"><x-lucide-settings width="18" height="18" />
                {{ t('notifications.settings') }}</a>
        </div>
        <section class="aurora-notifications-panel">
            <div class="aurora-inbox-tools">
                <div class="aurora-inbox-tabs">
                    @foreach (['all', 'unread'] as $tab)
                        <a href="{{ route('notifications.index', ['locale' => app()->getLocale(), 'filter' => $tab]) }}"
                            @if($filter === $tab) aria-current="page"
                            @endif>{{ t('notifications.' . $tab) }}@if($tab === 'unread') ({{ $unread }})@endif</a>
                    @endforeach
                </div>
                <form method="POST" action="{{ route('notifications.read-all', ['locale' => app()->getLocale()]) }}">
                    @csrf
                    <button class="aurora-inbox-text-button" type="submit"
                        @disabled(!$unread)>{{ t('notifications.read_all') }}</button>
                </form>
            </div>
            @include('notifications.items')
            @if($notifications->hasPages())
            <div class="aurora-notifications-pagination">{{ $notifications->links() }}</div>@endif
        </section>
    </div>
@endsection