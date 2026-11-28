@extends('layouts.app')
@section('title', $goal->title . ' | Aurora')
@section('content')
    @php
        $stages = $goal->milestones->sortBy('order_index')->values();
        $directTasks = $goal->directTasks->filter(fn($task) => !$task->archived_at || $task->completed_at);
        $completedStages = $stages->where('is_completed', true)->count();
        $progress = max(0, min(100, (int) $goal->progress));
        $categoryColor = $goal->category?->color ?? '';
        $accent = preg_match('/^#[0-9a-fA-F]{6}$/D', $categoryColor) ? $categoryColor : '#9b968f';
    @endphp
    <div class="container pl-page goal-review" style="--gr-accent: {{ $accent }}">
        <a class="pl-back gr-back" href="{{ route('plans.index', ['locale' => app()->getLocale()]) }}">
            <x-lucide-arrow-left class="aurora-icon" width="17" height="17" aria-hidden="true" focusable="false" />
            {{ t('plans.goals') }}
        </a>

        <section class="pl-panel gr-overview" aria-labelledby="gr-title">
            <header class="gr-overview-heading">
                <div class="gr-heading-copy">
                    @if($goal->category)
                        <div class="gr-category"><span class="gr-category-dot"
                                aria-hidden="true"></span>{{ $goal->category->translated_name }}</div>
                    @endif
                    <h1 id="gr-title">{{ $goal->title }}</h1>
                </div>
                <a class="pl-secondary gr-action"
                    href="{{ route('goals.edit', ['locale' => app()->getLocale(), 'goal' => $goal]) }}">
                    <x-lucide-pencil class="aurora-icon" width="15" height="15" aria-hidden="true" focusable="false" />
                    {{ t('plans.edit_goal') }}
                </a>
            </header>
            @if(filled($goal->description))
                <x-rich-text-content :value="$goal->description" class="gr-description" />
            @endif
            <div class="gr-progress-overview">
                <strong class="gr-progress-value">{{ $progress }}%</strong>
                <div class="gr-progress-copy">
                    <span>{{ t('goal_review.task_progress', ['done' => $doneTasksCount, 'total' => $tasksCount]) }}</span>
                    <div class="gr-meter" role="progressbar" aria-label="{{ t('goal_review.progress') }}" aria-valuemin="0"
                        aria-valuemax="100" aria-valuenow="{{ $progress }}">
                        <span style="width: {{ $progress }}%"></span>
                    </div>
                </div>
            </div>
            <div class="gr-stats">
                @if($stages->isNotEmpty())
                    <div class="gr-stat">
                        <strong>{{ $completedStages }} / {{ $stages->count() }}</strong>
                        <span>{{ t('goals.milestones') }}</span>
                    </div>
                @endif
                <div class="gr-stat">
                    <strong>{{ $doneTasksCount }} / {{ $tasksCount }}</strong>
                    <span>{{ t('plans.tasks') }}</span>
                </div>
                <div class="gr-stat">
                    <strong>{{ $goal->habits->count() }}</strong>
                    <span>{{ t('plans.linked_habits') }}</span>
                </div>
            </div>
        </section>

        <section class="pl-panel gr-plan" aria-labelledby="gr-plan-title">
            <header class="gr-section-heading">
                <h2 id="gr-plan-title">{{ t('goal_review.plan') }}</h2>
            </header>
            @if($stages->isNotEmpty())
                <ol class="gr-timeline">
                    @foreach($stages as $milestone)
                        @php
                            $stageTasks = $milestone->tasks->filter(fn($task) => !$task->archived_at || $task->completed_at);
                            $stageDone = $stageTasks->whereNotNull('completed_at')->count();
                            $stageProgress = max(0, min(100, (int) $milestone->progress));
                        @endphp
                        <li class="gr-stage {{ $milestone->is_completed ? 'is-completed' : '' }}">
                            <span class="gr-stage-marker" aria-hidden="true">
                                @if($milestone->is_completed)
                                    <x-lucide-check class="aurora-icon" width="16" height="16" aria-hidden="true" focusable="false" />
                                @else
                                    {{ $loop->iteration }}
                                @endif
                            </span>
                            <details class="gr-stage-details" open>
                                <summary class="gr-stage-summary">
                                    <div class="gr-stage-copy">
                                        <h3>{{ filled($milestone->title) ? $milestone->title : t('goals.untitled') }}</h3>
                                        <span>{{ t('goal_review.task_progress', ['done' => $stageDone, 'total' => $stageTasks->count()]) }}</span>
                                    </div>
                                    <div class="gr-stage-progress">
                                        <span>{{ $stageProgress }}%</span>
                                        <div class="gr-meter" role="progressbar" aria-label="{{ t('goal_review.progress') }}"
                                            aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $stageProgress }}">
                                            <span style="width: {{ $stageProgress }}%"></span>
                                        </div>
                                    </div>
                                    <x-lucide-chevron-down class="aurora-icon gr-chevron" width="18" height="18" aria-hidden="true"
                                        focusable="false" />
                                </summary>
                                <div class="gr-stage-tasks">
                                    @forelse($stageTasks as $task)
                                        @include('goals.partials.review-task-row')
                                    @empty
                                        <p class="pl-hint">{{ t('goals.no_tasks') }}</p>
                                    @endforelse
                                </div>
                            </details>
                        </li>
                    @endforeach
                </ol>
            @endif
            <div class="gr-direct {{ $stages->isNotEmpty() ? 'gr-direct-separated' : '' }}">
                <header class="gr-section-heading gr-direct-heading">
                    <h3>{{ t($stages->isNotEmpty() ? 'goal_review.direct_tasks' : 'plans.tasks') }}</h3>
                    <a class="pl-secondary gr-action"
                        href="{{ route('tasks.create', ['locale' => app()->getLocale(), 'goal' => $goal]) }}">
                        <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" focusable="false" />
                        {{ t('plans.new_task') }}
                    </a>
                </header>
                <div class="gr-direct-tasks">
                    @forelse($directTasks as $task)
                        @include('goals.partials.review-task-row')
                    @empty
                        <p class="pl-hint">{{ t('plans.direct_hint') }}</p>
                    @endforelse
                </div>
            </div>
        </section>

        <section class="pl-panel gr-habits" aria-labelledby="gr-habits-title">
            <header class="gr-section-heading">
                <h2 id="gr-habits-title">{{ t('plans.linked_habits') }}</h2>
                <a class="pl-secondary gr-action"
                    href="{{ route('habits.create', ['locale' => app()->getLocale(), 'goal' => $goal->id]) }}">
                    <x-lucide-plus class="aurora-icon" width="16" height="16" aria-hidden="true" focusable="false" />
                    {{ t('plans.add_habit') }}
                </a>
            </header>
            @forelse($goal->habits as $habit)
                @include('plans.habit-row')
            @empty
                <div class="gr-empty-habits">
                    <x-lucide-repeat class="aurora-icon" width="26" height="26" aria-hidden="true" focusable="false" />
                    <p>{{ t('plans.no_linked_habits') }}</p>
                    <span>{{ t('goal_review.habit_hint') }}</span>
                </div>
            @endforelse
        </section>
    </div>
@endsection