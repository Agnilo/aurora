{{-- Inert templates: only the requested layout is cloned during a slow navigation. --}}
<div class="container aurora-page-skeleton-host" data-page-skeleton-host hidden aria-hidden="true"></div>
<template data-page-skeleton-template="dashboard">
    <div class="aps-page">
        <div class="aps-dashboard">
            <div class="aps-grid aps-grid--areas">
                @for($i = 0; $i < 4; $i++)
                    <div class="aps-panel aps-area"><span class="aps-shape aps-icon"></span><span
                            class="aps-shape aps-line"></span><span class="aps-shape aps-meter"></span></div>
                @endfor
            </div>
            <div class="aps-panel aps-companion"><span class="aps-shape aps-line"></span><span
                    class="aps-shape aps-mascot"></span><span class="aps-shape aps-meter"></span></div>
        </div>
        <div class="aps-grid aps-grid--pair">
            @for($i = 0; $i < 2; $i++)
                <div class="aps-panel"><span class="aps-shape aps-heading"></span><x-page-skeleton-rows :count="4" /></div>
            @endfor
        </div>
    </div>
</template>
<template data-page-skeleton-template="mascot">
    <div class="mascot-customizer aps-mascot-page">
        <div class="mascot-back"><span class="aps-shape aps-ms-back-icon"></span><span
                class="aps-shape aps-ms-back-text"></span></div>
        <div class="mascot-shop-heading">
            <h1><span class="aps-shape aps-ms-title"></span></h1>
        </div>
        <p class="mascot-description"><span class="aps-shape aps-ms-description"></span></p>
        <div class="mascot-character-switcher">
            <span class="aps-shape aps-ms-character-label"></span>
            <div class="mascot-character-options aps-ms-character-options">
                <span class="aps-shape"></span><span class="aps-shape"></span>
            </div>
        </div>
        <div class="mascot-customizer-grid">
            <div class="mascot-panel mascot-preview-panel">
                <div class="mascot-room-stage">
                    <div class="aurora-mascot-scene-placeholder"><span class="aps-shape"></span></div>
                    <div class="mascot-shop-balance"><span class="aps-shape aps-ms-balance"></span></div>
                </div>
                <div class="mascot-editor-groups">
                    @for($i = 0; $i < 4; $i++)
                        <div class="mascot-editor-group"><span class="aps-shape aps-ms-group-icon"></span><span
                                class="aps-shape aps-ms-group-label"></span></div>
                    @endfor
                </div>
                <div class="mascot-actions">
                    <span class="aps-shape aps-ms-reset"></span><span class="aps-shape aps-ms-save"></span>
                </div>
            </div>
            <div class="mascot-panel mascot-options">
                <div class="mascot-accordion">
                    <div class="mascot-category">
                        <div class="mascot-category-toggle"><span class="aps-shape aps-ms-category-name"></span><span
                                class="aps-shape aps-ms-category-value"></span><span
                                class="aps-shape aps-ms-chevron"></span></div>
                        <div class="mascot-category-body aps-ms-hair-body">
                            <div class="mascot-choices">
                                @for($i = 0; $i < 2; $i++)
                                    <div class="mascot-choice">
                                        <div class="mascot-choice-content">
                                            <span class="mascot-item-preview"><span
                                                    class="aps-shape aps-ms-thumb"></span></span>
                                            <span class="aps-ms-choice-label"><span class="aps-shape"></span><span
                                                    class="aps-shape"></span></span>
                                            <span class="mascot-item-state"><span
                                                    class="aps-shape aps-ms-state"></span></span>
                                        </div>
                                    </div>
                                @endfor
                            </div>
                            <div class="mascot-hair-colors">
                                <span class="aps-shape aps-ms-color-label"></span>
                                <div class="mascot-hair-swatches">
                                    @for($i = 0; $i < 4; $i++)<span class="aps-shape aps-ms-swatch"></span>@endfor
                                </div>
                            </div>
                        </div>
                    </div>
                    @for($i = 0; $i < 4; $i++)
                        <div class="mascot-category">
                            <div class="mascot-category-toggle">
                                <span class="aps-shape aps-ms-category-name"></span><span
                                    class="aps-shape aps-ms-category-value"></span><span
                                    class="aps-shape aps-ms-chevron"></span>
                            </div>
                        </div>
                    @endfor
                </div>
            </div>
        </div>
    </div>
</template>
@foreach(['goals', 'tasks', 'habits', 'calendar', 'focus', 'progress', 'motivation', 'community', 'badges'] as $skeletonPage)
    <template data-page-skeleton-template="{{ $skeletonPage }}">
        <div class="aps-page">
            <div class="aps-page-heading"><span class="aps-shape aps-page-title"></span><span
                    class="aps-shape aps-subtitle"></span></div>
            @if($skeletonPage === 'goals')
                <div class="aps-grid aps-grid--areas">
                    @for($i = 0; $i < 4; $i++)
                        <div class="aps-panel aps-area"><span class="aps-shape aps-icon"></span><span
                                class="aps-shape aps-line"></span><span class="aps-shape aps-meter"></span></div>
                    @endfor
                </div>
                <div class="aps-panel"><span class="aps-shape aps-heading"></span><x-page-skeleton-rows :count="4" /></div>
            @elseif($skeletonPage === 'calendar' || $skeletonPage === 'habits')
                <div class="aps-panel">
                    <span class="aps-shape aps-heading"></span>
                    <div class="aps-grid aps-grid--calendar-tools"><span class="aps-shape aps-control"></span><span
                            class="aps-shape aps-control"></span><span class="aps-shape aps-control"></span></div>
                    <div class="aps-calendar-scroll">
                        <div class="aps-grid {{ $skeletonPage === 'calendar' ? 'aps-grid--calendar' : 'aps-grid--habits' }}">
                            @for($i = 0; $i < ($skeletonPage === 'calendar' ? 28 : 32); $i++)
                                <span class="aps-shape {{ $skeletonPage === 'calendar' ? 'aps-day' : 'aps-habit-cell' }}"></span>
                            @endfor
                        </div>
                    </div>
                </div>
            @elseif($skeletonPage === 'focus')
                <div class="aps-grid aps-grid--pair">
                    <div class="aps-panel aps-clock"><span class="aps-shape aps-heading"></span><span
                            class="aps-shape aps-clock-ring"></span><span class="aps-shape aps-control"></span></div>
                    <div class="aps-panel"><span class="aps-shape aps-heading"></span><x-page-skeleton-rows :count="4" /></div>
                </div>
            @elseif($skeletonPage === 'progress' || $skeletonPage === 'motivation')
                <div class="aps-panel">
                    <span class="aps-shape aps-heading"></span>
                    @if($skeletonPage === 'progress')
                        <div class="aps-grid aps-grid--metrics">@for($i = 0; $i < 3; $i++)<span
                        class="aps-shape aps-metric"></span>@endfor</div>
                    @endif
                    <div class="aps-grid aps-grid--pair">
                        <div class="aps-chart">
                            @if($skeletonPage === 'motivation')
                                <span class="aps-shape aps-radar"></span>
                            @else
                                @for($i = 0; $i < 7; $i++)<span class="aps-shape aps-chart-bar"></span>@endfor
                            @endif
                        </div>
                        <x-page-skeleton-rows :count="5" />
                    </div>
                </div>
                <div class="aps-grid aps-grid--pair">@for($i = 0; $i < 2; $i++)
                    <div class="aps-panel"><span class="aps-shape aps-heading"></span><span class="aps-shape aps-metric"></span>
                </div>@endfor
                </div>
            @elseif($skeletonPage === 'badges')
                <div class="aps-panel"><span class="aps-shape aps-heading"></span>
                    <div class="aps-grid aps-grid--badges">
                        @for($i = 0; $i < 12; $i++)
                            <div class="aps-badge"><span class="aps-shape aps-badge-art"></span><span
                                    class="aps-shape aps-line"></span><span class="aps-shape aps-short"></span></div>
                        @endfor
                    </div>
                </div>
            @else
                <div class="aps-panel"><span class="aps-shape aps-heading"></span><x-page-skeleton-rows :count="5" /></div>
            @endif
        </div>
    </template>
@endforeach
@include('components.profile-skeletons')
@include('components.form-skeletons')