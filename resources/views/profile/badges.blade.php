@extends('layouts.app')
@section('title', t('dashboard.ui.badges') . ' | Aurora')
@section('content')
<div class="container aurora-collection">
    @php($collectionPercent = $totalCount > 0 ? max(0, min(100, $earnedCount / $totalCount * 100)) : 0)
    <header class="collection-heading">
        <div>
            <h1>{{ t('dashboard.ui.badges') }}</h1>
            <p>{{ t('badge_collection.subtitle') }}</p>
        </div>
        <div class="collection-heading-progress">
            <div class="collection-progress-copy">
                <strong>{{ $earnedCount }} / {{ $totalCount }}</strong>
                <span>{{ t('badge_collection.unlocked') }}</span>
            </div>
            <div class="collection-progress-ring" role="img"
                aria-label="{{ t('badge_collection.unlocked') }}: {{ $earnedCount }} / {{ $totalCount }}">
                <x-progress-ring class="collection-ring-graphic" :value="$collectionPercent" :thickness="12.07" />
            </div>
        </div>
    </header>
    <section class="collection-panel collection-main">
        <nav class="collection-states" aria-label="{{ t('badge_collection.filter') }}">
            @foreach(['all', 'earned', 'locked'] as $option)
                <a href="{{ route('profile.badges', ['locale' => app()->getLocale(), 'category' => $category, 'state' => $option]) }}"
                    @if($state === $option) aria-current="page" @endif>{{ t('badge_collection.' . $option) }}</a>
            @endforeach
        </nav>
        <nav class="collection-categories" aria-label="{{ t('profile_settings.categories') }}">
            <a href="{{ route('profile.badges', ['locale' => app()->getLocale(), 'state' => $state]) }}"
                @if($category === 'all') aria-current="page" @endif>{{ t('badge_collection.all') }}</a>
            @foreach($categories as $key => $label)
                <a href="{{ route('profile.badges', ['locale' => app()->getLocale(), 'category' => $key, 'state' => $state]) }}"
                    @if($category === $key) aria-current="page" @endif>{{ t('gamification.' . $label) }}</a>
            @endforeach
        </nav>
        <div class="collection-grid">
            @forelse($collection as $row)
            @php($badge = $row['badge'])
            <button type="button" class="collection-badge {{ $row['earned'] ? 'is-earned' : 'is-locked' }}"
                data-bs-toggle="modal" data-bs-target="#collection-badge-{{ $badge->id }}">
                <span class="collection-art">@if($row['image'])<img src="{{ $row['image'] }}" alt=""
                loading="lazy">@else<x-lucide-award width="48" height="48" aria-hidden="true" />@endif</span>
                <strong>{{ $badge->translated_name }}</strong>
                <span class="collection-description">{{ $badge->translated_description }}</span>
                @if($row['earned'])<span class="collection-earned"><x-lucide-check width="15" height="15"
                    aria-hidden="true" />{{ t('badge_collection.earned_one') }}</span>
                    @if($row['awarded_at'])
                        <time class="collection-count" datetime="{{ \Illuminate\Support\Carbon::parse($row['awarded_at'])->toDateString() }}">{{ \Illuminate\Support\Carbon::parse($row['awarded_at'])->toDateString() }}</time>
                    @endif
                @elseif($row['required'])
                    <progress class="collection-badge-meter aurora-native-meter" aria-hidden="true"
                        value="{{ max(0, min($row['current'], $row['required'])) }}"
                        max="{{ max(1, $row['required']) }}"></progress>
                    <span class="collection-count">{{ $row['current'] }} / {{ $row['required'] }}</span>
                @else<span class="collection-count"><x-lucide-lock width="13" height="13"
                aria-hidden="true" />{{ t('badge_collection.locked_one') }}</span>@endif
            </button>
            @empty<p class="collection-empty">{{ t('badge_collection.empty') }}</p>@endforelse
        </div>
    </section>
    @foreach($collection as $row)
    @php($badge = $row['badge'])
    <div class="modal fade collection-modal" id="collection-badge-{{ $badge->id }}" tabindex="-1"
        aria-labelledby="collection-title-{{ $badge->id }}" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="collection-modal-top"><button class="collection-close" type="button" data-bs-dismiss="modal"
                        aria-label="{{ t('badge_collection.close') }}"><x-lucide-x width="20" height="20"
                            aria-hidden="true" /></button></div>
                <div class="collection-modal-body {{ $row['earned'] ? '' : 'is-locked' }}">
                    <div class="collection-art">@if($row['image'])<img src="{{ $row['image'] }}"
                    alt="">@else<x-lucide-award width="70" height="70" aria-hidden="true" />@endif</div>
                    <h2 id="collection-title-{{ $badge->id }}">{{ $badge->translated_name }}</h2>
                    <p>{{ $badge->translated_description }}</p>
                    @if($row['earned'])
                        <p class="collection-earned">{{ t('badge_collection.earned_one') }} @if($row['awarded_at']) |
                        {{ \Illuminate\Support\Carbon::parse($row['awarded_at'])->format('Y-m-d') }} @endif
                        </p>
                    @else<p>{{ t('badge_collection.locked_one') }} @if($row['required']) | {{ $row['current'] }} /
                        {{ $row['required'] }} @endif
                    </p>@endif
                </div>
            </div>
        </div>
    </div>
    @endforeach
</div>
@endsection