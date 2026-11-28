@php
    $adaptiveFocus = app(\App\Services\Preferences\AdaptiveGamificationService::class)
        ->dashboardFocus($user, $activeGoals, $visibleCategoryLevels);
    $adaptiveFocus = array_values(array_filter($adaptiveFocus, fn($item) => \Illuminate\Support\Facades\Route::has($item['route'])));
@endphp
@if($adaptiveFocus)
    <div class="dashboard-adaptive-focus" aria-label="{{ t('dashboard.adaptive.recommendation') }}">
        @foreach($adaptiveFocus as $item)
            <a class="dashboard-adaptive-link" data-adaptive-focus="{{ $item['type'] }}"
                href="{{ route($item['route'], ['locale' => app()->getLocale()] + $item['parameters']) }}">
                <x-dynamic-component :component="'lucide-' . $item['icon']" class="aurora-icon dashboard-adaptive-icon"
                    width="17" height="17" aria-hidden="true" focusable="false" />
                <span>{{ t('dashboard.adaptive.' . $item['key'], $item['replace']) }}</span>
                <x-lucide-chevron-right class="aurora-icon dashboard-adaptive-arrow" width="15" height="15" aria-hidden="true"
                    focusable="false" />
            </a>
        @endforeach
    </div>
    <style>
        .dashboard-adaptive-focus {
            display: grid;
            gap: 4px;
            margin-top: 6px;
        }

        .dashboard-adaptive-link {
            display: flex;
            align-items: center;
            gap: 9px;
            padding: 9px 10px;
            border-radius: var(--radius-md, 8px);
            background: var(--color-bg-soft, #f3f0ed);
            color: var(--color-text-main, #28232c);
            font: 500 13px/1.45 var(--font-ui, sans-serif);
            text-decoration: none;
            min-width: 0;
        }

        .dashboard-adaptive-link span {
            flex: 1;
            min-width: 0;
            overflow-wrap: anywhere;
        }

        .dashboard-adaptive-link .aurora-icon {
            flex: none;
        }

        .dashboard-adaptive-link .dashboard-adaptive-arrow {
            color: var(--color-text-muted, #756c72);
        }

        .dashboard-adaptive-link:hover {
            color: var(--color-text-main, #28232c);
            background: var(--color-bg-muted, #ece8e5);
            text-decoration: none;
        }

        .dashboard-adaptive-link:focus-visible {
            outline: 2px solid var(--color-focus, #bc8392);
            outline-offset: 2px;
        }
    </style>
@endif