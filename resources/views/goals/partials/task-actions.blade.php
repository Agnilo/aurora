@once
    @php
        $taskToggleUrl = route('tasks.toggle-complete', [
            'locale' => app()->getLocale(),
            'task' => '__TASK__',
        ]);
        $taskSaveError = t('dashboard_v2.save_error');
    @endphp

    <template data-goal-task-actions data-toggle-url="{{ $taskToggleUrl }}" data-csrf-token="{{ csrf_token() }}"
        data-error-message="{{ $taskSaveError }}"></template>
@endonce