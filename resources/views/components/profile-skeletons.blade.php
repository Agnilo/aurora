{{-- Profile skeletons use the same layout classes as profile.layout. --}}
@foreach(['details', 'password', 'personalization', 'notifications', 'privacy', 'avatar'] as $profileSkeleton)
    <template data-page-skeleton-template="profile-{{ $profileSkeleton }}">
        <div class="profile-page pr-settings-page aps-profile-page">
            <header class="pr-heading">
                <div class="pr-avatar-wrap"><span class="pr-avatar aps-shape aps-profile-avatar"></span><span class="pr-avatar-edit aps-shape"></span></div>
                <div class="pr-identity aps-profile-identity"><span class="aps-shape aps-profile-title"></span><span class="aps-shape aps-profile-handle"></span></div>
                <span class="pr-public-link aps-profile-public-link"><span class="aps-shape aps-line"></span></span>
            </header>
            <section class="pr-panel pr-settings-panel">
                <div class="pr-tabs">
                    @foreach(['details', 'password', 'personalization', 'notifications', 'privacy'] as $profileTab)
                        <span class="pr-tab {{ ($profileSkeleton === 'avatar' ? 'details' : $profileSkeleton) === $profileTab ? 'is-active' : '' }}"><span class="aps-shape aps-profile-tab"></span></span>
                    @endforeach
                </div>
                <div class="pr-settings-content">
                    <div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div>
                    @if($profileSkeleton === 'details' || $profileSkeleton === 'password')
                        <div class="pr-form">
                            @if($profileSkeleton === 'details')
                                <div class="pr-form-grid">
                                    @for($i = 0; $i < 3; $i++)
                                        <div class="pr-field {{ $i === 2 ? 'aps-profile-full' : '' }}"><span class="aps-shape aps-profile-label"></span><span class="aps-shape aps-profile-input"></span></div>
                                    @endfor
                                </div>
                                <div class="pr-field"><span class="aps-shape aps-profile-label"></span><span class="aps-shape aps-profile-textarea"></span></div>
                            @else
                                @for($i = 0; $i < 3; $i++)
                                    <div class="pr-field"><span class="aps-shape aps-profile-label"></span><span class="aps-shape aps-profile-input"></span></div>
                                    @if($i === 1)<span class="aps-shape aps-profile-description"></span>@endif
                                @endfor
                            @endif
                            <div class="pr-actions"><span class="aps-shape aps-profile-button"></span></div>
                        </div>
                    @elseif($profileSkeleton === 'avatar')
                        <div class="pr-form">
                            <div class="pr-avatar-editor"><span class="pr-avatar pr-avatar-large aps-shape aps-profile-avatar"></span><div class="pr-field"><span class="aps-shape aps-profile-label"></span><span class="aps-shape aps-profile-input"></span></div></div>
                            <span class="aps-shape aps-profile-description aps-profile-centered"></span>
                            <div class="pr-actions"><span class="aps-shape aps-profile-button"></span></div>
                        </div>
                    @elseif($profileSkeleton === 'notifications')
                        <div class="aps-profile-copy"><span class="aps-shape aps-profile-description"></span><span class="aps-shape aps-profile-description"></span></div>
                        <div class="pr-form">
                            <div class="aurora-notifications-settings">
                                @for($i = 0; $i < 5; $i++)
                                    <div class="aurora-notifications-setting aps-profile-switch-row"><div class="aps-profile-copy"><span class="aps-shape aps-line"></span><span class="aps-shape aps-profile-description"></span></div><span class="aps-shape aps-profile-switch"></span></div>
                                @endfor
                            </div>
                            <div class="pr-actions"><span class="aps-shape aps-profile-button"></span></div>
                        </div>
                    @elseif($profileSkeleton === 'privacy')
                        @for($i = 0; $i < 3; $i++)
                            <div class="{{ $i > 0 ? 'pr-settings-section' : '' }}">
                                @if($i > 0)<div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div>@endif
                                <div class="pr-form"><div class="pr-privacy-choice"><div class="aps-profile-copy"><span class="aps-shape aps-line"></span><span class="aps-shape aps-profile-description"></span></div><span class="aps-shape aps-profile-switch"></span></div><div class="pr-actions"><span class="aps-shape aps-profile-button"></span></div></div>
                            </div>
                        @endfor
                        <div class="pr-settings-section"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><span class="aps-shape aps-profile-description"></span></div>
                    @else
                        <div class="aps-profile-copy"><span class="aps-shape aps-profile-description"></span><span class="aps-shape aps-line"></span></div>
                        <div class="pr-active-personalization"><span class="aps-shape aps-profile-section-title"></span><div class="pr-active-personalization-values">
                            @for($i = 0; $i < 7; $i++)<div><span class="aps-shape aps-line"></span><span class="aps-shape aps-profile-value"></span></div>@endfor
                        </div></div>
                    @endif
                </div>
            </section>
        </div>
    </template>
@endforeach
<template data-page-skeleton-template="public-profile">
    <div class="profile-page public-profile-page aps-profile-page">
        <header class="pr-heading"><span class="pr-avatar aps-shape aps-profile-avatar"></span><div class="pr-identity aps-profile-identity"><span class="aps-shape aps-short"></span><span class="aps-shape aps-profile-title"></span><span class="aps-shape aps-profile-handle"></span></div></header>
        <div class="pr-columns aps-profile-public-columns">
            <div class="pp-main">
                <section class="pr-panel"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><span class="aps-shape aps-profile-description"></span></section>
                <section class="pr-panel">
                    <div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div>
                    <div class="pp-progress-list">
                        @for($i = 0; $i < 3; $i++)
                            <div class="pp-progress-item">
                                <span class="aps-shape aps-profile-progress-name"></span>
                                <div class="pp-progress-ring">
                                    <span class="aps-profile-progress-ring"></span>
                                </div>
                            </div>
                        @endfor
                    </div>
                </section>
                <section class="pr-panel aps-profile-game"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><div class="pr-badges">
                    @for($i = 0; $i < 3; $i++)<div class="pr-badge aps-profile-badge"><span class="aps-shape aps-badge-art"></span><span class="aps-shape aps-short"></span></div>@endfor
                </div></section>
            </div>
            <aside class="pr-sidebar aps-profile-game"><section class="pr-panel pp-mascot-panel"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><div class="pp-mascot-stage"><span class="aps-shape"></span></div></section><div class="pr-panel pr-stats"><div class="pr-section-title"><span class="aps-shape aps-profile-section-title"></span></div><div class="pr-level"><span class="aps-shape aps-line"></span></div><span class="aps-shape aps-meter"></span><x-page-skeleton-rows :count="3" /></div></aside>
        </div>
    </div>
</template>
