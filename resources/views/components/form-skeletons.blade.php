{{-- Inert placeholders: no actual inputs, form IDs or submitted values. --}}
@foreach(['goal' => 'goals', 'task' => 'tasks', 'habit' => 'habits'] as $formKind => $formResource)
    @foreach(['create', 'edit'] as $formAction)
        @php
            $formParams = ['locale' => app()->getLocale()];
            if ($formAction === 'edit') {
                $formParams[$formKind] = '__aurora_record__';
            }
        @endphp
        <template data-page-skeleton-template="{{ $formKind }}-{{ $formAction }}"
            data-form-route="{{ route($formResource . '.' . $formAction, $formParams) }}">
            @if($formKind === 'goal')
                <div class="goal-editor aps-form-page">
                    <header class="gf-page-heading"><span class="aps-shape aps-page-title"></span></header>
                    <div class="goal-form">
                        <section class="gf-panel">
                            <div class="gf-section-heading"><span class="aps-shape afs-number"></span><span
                                    class="aps-shape aps-line"></span></div>
                            <div class="gf-field"><span class="aps-shape afs-label"></span><span class="aps-shape afs-input"></span>
                            </div>
                            <div class="gf-field"><span class="aps-shape afs-label"></span><span
                                    class="aps-shape afs-textarea"></span></div>
                            <div class="gf-grid gf-grid-two">
                                @for($field = 0; $field < 2; $field++)
                                    <div class="gf-field"><span class="aps-shape afs-label"></span><span
                                            class="aps-shape afs-input"></span></div>
                                @endfor
                            </div>
                        </section>
                        <section class="gf-panel gf-settings">
                            <div class="gf-section-heading afs-collapsed"><span class="aps-shape afs-number"></span><span
                                    class="aps-shape aps-line"></span><span class="aps-shape afs-chevron"></span></div>
                        </section>
                        <section class="gf-panel">
                            <div class="gf-section-heading"><span class="aps-shape afs-number"></span><span
                                    class="aps-shape aps-line"></span></div>
                            <span class="aps-shape afs-hint"></span>
                            @if($formAction === 'edit')
                                <div class="gf-milestone afs-milestone">
                                    <span class="aps-shape aps-line"></span>
                                    <div class="gf-grid gf-grid-two">
                                        @for($field = 0; $field < 2; $field++)
                                            <div class="gf-field"><span class="aps-shape afs-label"></span><span
                                                    class="aps-shape afs-input"></span></div>
                                        @endfor
                                    </div>
                                </div>
                            @endif
                            <span class="aps-shape afs-button afs-button-wide"></span>
                        </section>
                        <div class="gf-actions"><span class="aps-shape afs-button"></span><span
                                class="aps-shape afs-button afs-button-wide"></span></div>
                    </div>
                </div>
            @else
                <div class="pl-page pl-form-page aps-form-page">
                    <span class="aps-shape afs-back"></span>
                    <h1><span class="aps-shape aps-page-title"></span></h1>
                    <p class="pl-form-intro"><span class="aps-shape aps-subtitle"></span></p>
                    <div class="pl-panel pl-form pl-editor">
                        <div class="pl-editor-section">
                            <div class="afs-field"><span class="aps-shape afs-label"></span><span
                                    class="aps-shape afs-input"></span></div>
                            <div class="pl-fields">
                                @for($field = 0; $field < 2; $field++)
                                    <div class="afs-field"><span class="aps-shape afs-label"></span><span
                                            class="aps-shape afs-input"></span></div>
                                @endfor
                            </div>
                            @if($formKind === 'task')
                                <div class="aurora-flag-group afs-flags"><span class="aps-shape afs-flag"></span><span
                                        class="aps-shape afs-flag"></span></div>
                            @endif
                        </div>
                        <div class="pl-editor-section">
                            <span class="aps-shape afs-heading"></span>
                            <div class="pl-presets">
                                @for($preset = 0; $preset < 4; $preset++)
                                    <span class="aps-shape afs-preset"></span>
                                @endfor
                            </div>
                        </div>
                        <div class="pl-editor-section">
                            <span class="aps-shape afs-heading"></span><span class="aps-shape afs-input"></span>
                        </div>
                        <div class="pl-editor-section afs-reward">
                            <span class="aps-shape afs-label"></span><span class="aps-shape afs-input"></span>
                        </div>
                        <div class="pl-more afs-more">
                            <span class="aps-shape aps-line"></span>
                            @if($formAction === 'edit')
                                <div class="pl-more-content">
                                    <div class="afs-field"><span class="aps-shape afs-label"></span><span
                                            class="aps-shape afs-textarea"></span></div>
                                    @if($formKind === 'habit')
                                        <div class="pl-fields">
                                            @for($field = 0; $field < 2; $field++)
                                                <div class="afs-field"><span class="aps-shape afs-label"></span><span
                                                        class="aps-shape afs-input"></span></div>
                                            @endfor
                                        </div>
                                        <div class="afs-field"><span class="aps-shape afs-label"></span><span
                                                class="aps-shape afs-input"></span></div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="{{ $formKind === 'task' ? 'pl-task-actions' : 'pl-editor-actions' }} afs-actions">
                            <span class="aps-shape afs-button afs-button-wide"></span><span class="aps-shape afs-button"></span>
                        </div>
                    </div>
                    @if($formKind === 'habit' && $formAction === 'edit')
                        <div class="pl-secondary-actions"><span class="aps-shape afs-button"></span></div>
                        <section class="pl-panel"><span class="aps-shape aps-heading"></span><x-page-skeleton-rows :count="2" />
                        </section>
                    @endif
                </div>
            @endif
        </template>
    @endforeach
@endforeach

{{-- Goal detail navigation placeholder. --}}
<template data-page-skeleton-template="goal-show"
    data-form-route="{{ route('goals.show', ['locale' => app()->getLocale(), 'goal' => '__aurora_record__']) }}">
    <div class="pl-page goal-review aps-form-page">
        <span class="gr-back aps-shape afs-back"></span>
        <section class="pl-panel gr-overview">
            <header class="gr-overview-heading">
                <div class="gr-heading-copy">
                    <div class="gr-category"><span class="aps-shape afs-label"></span></div>
                    <span class="aps-shape aps-page-title"></span>
                </div>
                <span class="aps-shape afs-button"></span>
            </header>
            <div class="gr-description"><span class="aps-shape aps-subtitle"></span></div>
            <div class="gr-progress-overview">
                <span class="aps-shape afs-number"></span>
                <div class="gr-progress-copy"><span class="aps-shape aps-line"></span><span
                        class="aps-shape aps-meter"></span></div>
            </div>
            <div class="gr-stats">
                @for($reviewStat = 0; $reviewStat < 3; $reviewStat++)
                    <div class="gr-stat"><span class="aps-shape afs-heading"></span><span
                            class="aps-shape aps-short"></span></div>
                @endfor
            </div>
        </section>
        <section class="pl-panel gr-plan">
            <header class="gr-section-heading"><span class="aps-shape afs-heading"></span></header>
            <ol class="gr-timeline">
                <li class="gr-stage">
                    <span class="aps-shape gr-stage-marker"></span>
                    <div class="gr-stage-details">
                        <div class="gr-stage-summary">
                            <div class="gr-stage-copy"><span class="aps-shape aps-line"></span><span
                                    class="aps-shape aps-short"></span></div>
                            <div class="gr-stage-progress"><span class="aps-shape aps-short"></span><span
                                    class="aps-shape aps-meter"></span></div>
                        </div>
                        <div class="gr-stage-tasks"><x-page-skeleton-rows :count="2" /></div>
                    </div>
                </li>
            </ol>
            <div class="gr-direct gr-direct-separated">
                <header class="gr-section-heading gr-direct-heading"><span class="aps-shape afs-heading"></span><span
                        class="aps-shape afs-button"></span></header>
                <x-page-skeleton-rows :count="2" />
            </div>
        </section>
        <section class="pl-panel gr-habits">
            <header class="gr-section-heading"><span class="aps-shape afs-heading"></span><span
                    class="aps-shape afs-button"></span></header>
            <x-page-skeleton-rows :count="1" />
        </section>
    </div>
</template>