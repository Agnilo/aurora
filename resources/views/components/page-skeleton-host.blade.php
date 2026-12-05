{{-- Only route metadata is rendered per request; Vite supplies the inert markup. --}}
@php
    $skeletonFormRoutes = [];
    foreach (['goal' => 'goals', 'task' => 'tasks', 'habit' => 'habits'] as $skeletonKind => $skeletonResource) {
        foreach (['create', 'edit'] as $skeletonAction) {
            $skeletonParams = ['locale' => app()->getLocale()];
            if ($skeletonAction === 'edit') {
                $skeletonParams[$skeletonKind] = '__aurora_record__';
            }
            $skeletonFormRoutes[$skeletonKind . '-' . $skeletonAction] = route($skeletonResource . '.' . $skeletonAction, $skeletonParams);
        }
    }
    $skeletonFormRoutes['goal-show'] = route('goals.show', ['locale' => app()->getLocale(), 'goal' => '__aurora_record__']);
@endphp
<div class="container aurora-page-skeleton-host" data-page-skeleton-host
    data-form-routes="{{ json_encode($skeletonFormRoutes, JSON_THROW_ON_ERROR) }}" hidden aria-hidden="true"></div>