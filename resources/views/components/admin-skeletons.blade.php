{{-- Inert navigation placeholders; no queries or live form controls. --}}
<div data-admin-skeleton-host data-admin-base="{{ route('admin.dashboard', ['locale' => app()->getLocale()]) }}" data-admin-route-map="{{ json_encode(array_flip(\App\Support\LocalizedRoutes::SEGMENTS), JSON_THROW_ON_ERROR) }}" hidden aria-hidden="true"></div>
@foreach(['table', 'lookups', 'form', 'dashboard', 'game-dashboard', 'mascot-editor', 'mascot-defaults'] as $kind)
    <template data-admin-skeleton-template="{{ $kind }}">
        <div class="aas-page">
            <div class="aas-heading">
                <div class="aas-copy">
                    <span class="aps-shape aas-title"></span>
                    @if(in_array($kind, ['dashboard', 'game-dashboard', 'mascot-editor', 'mascot-defaults'], true))
                        <span class="aps-shape aas-subtitle"></span>
                    @endif
                </div>
                @if(in_array($kind, ['table', 'lookups'], true))<span class="aps-shape aas-button"></span>@endif
            </div>
            @if(in_array($kind, ['table', 'lookups'], true))
                @if($kind === 'table')
                    <div class="aas-filters">
                        @for($i = 0; $i < 2; $i++)
                            <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                        @endfor
                        <span class="aps-shape aas-button"></span>
                    </div>
                @endif
                @for($panel = 0; $panel < ($kind === 'lookups' ? 2 : 1); $panel++)
                    <section class="admin-panel aas-table-panel">
                        @if($kind === 'lookups')<div class="aas-panel-heading"><span class="aps-shape aas-label"></span><span class="aps-shape aas-button"></span></div>@endif
                        <div class="aas-table-scroll">
                            <table class="table align-middle mb-0 aas-table" role="presentation">
                                <thead><tr>@for($i = 0; $i < 5; $i++)<td><span class="aps-shape aas-label"></span></td>@endfor</tr></thead>
                                <tbody>
                                    @for($row = 0; $row < ($kind === 'lookups' ? 4 : 9); $row++)
                                        <tr>
                                            @for($column = 0; $column < 4; $column++)<td><span class="aps-shape aas-cell"></span></td>@endfor
                                            <td><div class="aas-cell-actions"><span class="aps-shape aas-mini-button"></span><span class="aps-shape aas-mini-button"></span></div></td>
                                        </tr>
                                    @endfor
                                </tbody>
                            </table>
                        </div>
                    </section>
                @endfor
                <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions">@for($i = 0; $i < 4; $i++)<span class="aps-shape aas-page-button"></span>@endfor</div></div>
            @elseif($kind === 'dashboard' || $kind === 'game-dashboard')
                <div class="admin-feature-stats aas-stats">
                    <div class="admin-feature-metrics">
                        @for($i = 0; $i < 4; $i++)
                            <div class="admin-panel admin-feature-metric"><span class="aps-shape aas-label"></span><span class="aps-shape aas-value"></span></div>
                        @endfor
                    </div>
                    @if($kind === 'dashboard')
                        <section class="admin-panel aas-chart-panel">
                            <span class="aps-shape aas-section-title"></span>
                            @for($i = 0; $i < 6; $i++)<div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>@endfor
                        </section>
                    @endif
                    <div class="aas-pair">
                        @for($panel = 0; $panel < 4; $panel++)
                            <section class="admin-panel aas-chart-panel"><span class="aps-shape aas-section-title"></span>
                                @for($i = 0; $i < 4; $i++)<div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>@endfor
                            </section>
                        @endfor
                    </div>
                </div>
            @elseif($kind === 'mascot-editor')
                <div class="admin-mascot-editor">
                    <section class="admin-panel admin-mascot-preview aas-fields">
                        <div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                        <div class="admin-mascot-stage aas-mascot-stage"><span class="aps-shape aas-mascot-art"></span></div>
                        <div class="admin-mascot-fields-grid">
                            @for($i = 0; $i < 6; $i++)<div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>@endfor
                        </div>
                    </section>
                    <section class="admin-panel aas-fields aas-form-panel">
                        @for($i = 0; $i < 7; $i++)<div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>@endfor
                        <div class="aas-form-actions"><span class="aps-shape aas-button"></span></div>
                    </section>
                </div>
            @elseif($kind === 'mascot-defaults')
                <div class="row g-3 align-items-stretch">
                    @for($character = 0; $character < 2; $character++)
                        <div class="col-12 col-xl-6 d-flex">
                            <section class="admin-panel aas-fields aas-form-panel w-100">
                                <span class="aps-shape aas-section-title"></span>
                                <div class="admin-mascot-fields-grid">
                                    @for($i = 0; $i < 10; $i++)<div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>@endfor
                                </div>
                                <div class="aas-form-actions"><span class="aps-shape aas-button"></span></div>
                            </section>
                        </div>
                    @endfor
                </div>
            @else
                <section class="admin-panel aas-fields aas-form-panel">
                    @for($i = 0; $i < 5; $i++)<div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>@endfor
                    <div class="aas-form-actions"><span class="aps-shape aas-button"></span><span class="aps-shape aas-button"></span></div>
                </section>
            @endif
        </div>
    </template>
@endforeach

{{-- Gamification index pages: statistics precede the configuration list. --}}
@foreach([
    'levels' => ['metrics' => 3, 'columns' => 5, 'rows' => 4, 'actions' => 2],
    'xp-rules' => ['metrics' => 1, 'columns' => 4, 'rows' => 3, 'actions' => 1],
    'coin-rewards' => ['metrics' => 3, 'columns' => 3, 'rows' => 4, 'actions' => 1],
    'mascot-items' => ['metrics' => 5, 'columns' => 7, 'rows' => 6, 'actions' => 2],
    'streak-rewards' => ['metrics' => 3, 'columns' => 5, 'rows' => 8, 'actions' => 1],
    'badges' => ['metrics' => 4, 'columns' => 8, 'rows' => 6, 'actions' => 2],
] as $feature => $shape)
    <template data-admin-skeleton-template="game-{{ $feature }}">
        <div class="aas-page aas-game-feature aas-game-feature--{{ $feature }}">
            <div class="aas-heading admin-create-heading"><span class="aps-shape aas-title"></span>
                @if(in_array($feature, ['levels', 'mascot-items', 'streak-rewards', 'badges'], true))
                    <div class="aas-game-actions admin-create-actions">
                        @if($feature === 'mascot-items')<span class="aps-shape aas-button aas-game-default-button"></span>@endif
                        <span class="aps-shape aas-button"></span>
                    </div>
                @endif
            </div>
            <div class="admin-feature-stats aas-stats aas-game-stats {{ $feature === 'xp-rules' ? 'admin-feature-stats--xp' : '' }}">
                <div class="admin-feature-metrics">
                    @for($i = 0; $i < $shape['metrics']; $i++)
                        <div class="admin-panel admin-feature-metric aas-game-metric">
                            <span class="aps-shape aas-label"></span>
                            <span class="aps-shape aas-value"></span>
                        </div>
                    @endfor
                </div>
                @if($feature === 'levels')
                    <section class="admin-panel aas-chart-panel aas-game-level-chart">
                        <span class="aps-shape aas-section-title"></span>
                        @for($i = 0; $i < 2; $i++)
                            <div class="aas-chart-row"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span><span class="aps-shape aas-number"></span></div>
                        @endfor
                    </section>
                @elseif(in_array($feature, ['xp-rules', 'coin-rewards', 'mascot-items'], true))
                    <div class="{{ $feature === 'coin-rewards' ? 'aas-pair' : 'aas-game-full' }}">
                        @foreach($feature === 'coin-rewards' ? [3, 6] : [$feature === 'xp-rules' ? 5 : 6] as $rowCount)
                            <section class="admin-panel aas-table-panel aas-game-stat-table">
                                <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                                <div class="aas-table-scroll">
                                    <table class="table align-middle mb-0 aas-table" role="presentation">
                                        <thead><tr>@for($i = 0; $i < ($feature === 'mascot-items' ? 4 : 3); $i++)<td><span class="aps-shape aas-label"></span></td>@endfor</tr></thead>
                                        <tbody>
                                            @for($row = 0; $row < $rowCount; $row++)
                                                <tr>@for($i = 0; $i < ($feature === 'mascot-items' ? 4 : 3); $i++)<td><span class="aps-shape aas-cell"></span></td>@endfor</tr>
                                            @endfor
                                        </tbody>
                                    </table>
                                </div>
                            </section>
                        @endforeach
                    </div>
                @elseif($feature === 'badges')
                    <section class="admin-panel aas-chart-panel aas-game-badge-chart">
                        <span class="aps-shape aas-section-title"></span>
                        <div class="aas-game-ranking">
                            @for($i = 0; $i < 6; $i++)
                                <div class="aas-game-rank"><span class="aps-shape aas-game-badge-icon"></span><div class="aas-game-rank-copy"><span class="aps-shape aas-label"></span><span class="aps-shape aas-meter"></span></div><span class="aps-shape aas-number"></span></div>
                            @endfor
                        </div>
                    </section>
                @endif
            </div>
            @if(in_array($feature, ['mascot-items', 'badges'], true))
                <div class="aas-game-filters">
                    @for($i = 0; $i < 3; $i++)<div class="aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>@endfor
                    <span class="aps-shape aas-button"></span><span class="aps-shape aas-button"></span>
                </div>
            @endif
            @foreach($feature === 'xp-rules' ? [3, 2, 3] : [$shape['rows']] as $configRows)
            <section class="admin-panel aas-table-panel aas-game-list">
                @if($feature === 'xp-rules')
                    <div class="aas-panel-heading"><span class="aps-shape aas-section-title"></span></div>
                @endif
                <div class="aas-table-scroll">
                    <table class="table align-middle mb-0 aas-table" role="presentation">
                        <thead><tr>@for($i = 0; $i < $shape['columns']; $i++)<td><span class="aps-shape {{ $i === 0 && in_array($feature, ['mascot-items', 'badges'], true) ? 'aas-game-checkbox' : 'aas-label' }}"></span></td>@endfor</tr></thead>
                        <tbody>
                            @for($row = 0; $row < $configRows; $row++)
                                <tr>
                                    @for($column = 0; $column < $shape['columns'] - 1; $column++)
                                        <td>
                                            @if($column === 0 && in_array($feature, ['mascot-items', 'badges'], true))
                                                <span class="aps-shape aas-game-checkbox"></span>
                                            @elseif($column === 1 && $feature === 'badges')
                                                <span class="aps-shape aas-game-badge-icon"></span>
                                            @elseif($column === 1 && $feature === 'mascot-items')
                                                <div class="aas-game-item"><span class="aps-shape aas-game-badge-icon"></span><span class="aps-shape aas-cell"></span></div>
                                            @else
                                                <span class="aps-shape aas-cell"></span>
                                            @endif
                                        </td>
                                    @endfor
                                    <td><div class="aas-cell-actions">@for($i = 0; $i < $shape['actions']; $i++)<span class="aps-shape aas-mini-button"></span>@endfor</div></td>
                                </tr>
                            @endfor
                        </tbody>
                    </table>
                </div>
            </section>
            @endforeach
            @if(in_array($feature, ['mascot-items', 'badges'], true))
                <div class="aas-pagination"><span class="aps-shape aas-button"></span><div class="aas-cell-actions">@for($i = 0; $i < 4; $i++)<span class="aps-shape aas-page-button"></span>@endfor</div></div>
            @endif
        </div>
    </template>
@endforeach

{{-- Page-specific list layouts; placeholders only, no database calls. --}}
@php
    $aasLists = [
        'users' => ['columns' => ['id', 'text', 'text', 'role', 'actions'], 'rows' => 9, 'buttons' => 0, 'actions' => 1],
        'translations' => ['columns' => ['check', 'key', 'copy', 'copy', 'actions'], 'rows' => 9, 'buttons' => 3, 'actions' => 2],
        'translation-groups' => ['columns' => ['key', 'text', 'actions'], 'rows' => 10, 'buttons' => 1, 'actions' => 2],
        'languages' => ['columns' => ['short-key', 'text', 'status', 'status', 'actions'], 'rows' => 2, 'buttons' => 1, 'actions' => 2],
        'questions' => ['columns' => ['id', 'question', 'type', 'text', 'id', 'actions'], 'rows' => 7, 'buttons' => 1, 'actions' => 1],
        'badge-categories' => ['columns' => ['key', 'text', 'status', 'actions'], 'rows' => 7, 'buttons' => 1, 'actions' => 1],
        'lookup-goals' => ['columns' => ['drag', 'key', 'text', 'dot', 'actions'], 'rows' => 3, 'blocks' => [3, 4, 3], 'buttons' => 0, 'actions' => 2],
        'lookup-tasks' => ['columns' => ['drag', 'key', 'text', 'dot', 'actions'], 'rows' => 3, 'blocks' => [3, 4, 3], 'buttons' => 0, 'actions' => 2],
        'lookup-categories' => ['columns' => ['drag', 'key', 'text', 'dot', 'actions'], 'rows' => 4, 'blocks' => [4], 'buttons' => 0, 'actions' => 2],
    ];
@endphp
@foreach($aasLists as $list => $shape)
    <template data-admin-skeleton-template="list-{{ $list }}">
        <section class="aas-list-refined aas-list--{{ $list }}">
            <div class="admin-page-heading aas-list-heading admin-create-heading">
                <div class="aas-list-heading-copy">
                    <span class="aps-shape aas-list-title"></span>
                    @if($list === 'questions')<span class="aps-shape aas-subtitle"></span>@endif
                </div>
                @if($shape['buttons'] > 0)
                    <div class="aas-list-buttons admin-create-actions">
                        @for($i = 0; $i < $shape['buttons']; $i++)<span class="aps-shape aas-list-button"></span>@endfor
                    </div>
                @endif
            </div>
            @if($list === 'translations')
                <div class="d-flex flex-wrap align-items-end gap-3 aas-list-translation-filters">
                    <div class="admin-translation-group-filter aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                    <div class="admin-translation-search-filter aas-field"><span class="aps-shape aas-label"></span><div class="aas-list-search"><span class="aps-shape aas-input"></span><span class="aps-shape aas-list-search-button"></span></div></div>
                </div>
            @elseif($list === 'questions')
                <div class="admin-filter-card aas-list-question-filters">
                    <div class="row g-3 align-items-end">
                        @foreach(['col-lg-5', 'col-md-4 col-lg-2', 'col-md-4 col-lg-2'] as $columnClass)
                            <div class="{{ $columnClass }} aas-field"><span class="aps-shape aas-label"></span><span class="aps-shape aas-input"></span></div>
                        @endforeach
                        <div class="col-md-4 col-lg-3 d-flex gap-2"><span class="aps-shape aas-list-filter-button"></span><span class="aps-shape aas-list-filter-button"></span></div>
                    </div>
                </div>
            @elseif(isset($shape['blocks']))
                <div class="admin-tabs aas-list-tabs">
                    @for($i = 0; $i < 3; $i++)<span class="aps-shape aas-list-tab"></span>@endfor
                </div>
            @endif
            @foreach(($shape['blocks'] ?? [$shape['rows']]) as $blockRows)
                <div class="admin-panel aas-table-panel aas-list-panel {{ isset($shape['blocks']) ? 'admin-lookup-panel' : '' }}">
                    @if(isset($shape['blocks']))
                        <div class="admin-section-heading aas-list-block-heading"><span class="aps-shape aas-section-title"></span><span class="aps-shape aas-list-button"></span></div>
                    @endif
                    <div class="table-responsive aas-table-scroll">
                        <table class="table table-hover align-middle mb-0 aas-table aas-list-table" role="presentation">
                            <thead><tr>
                                @foreach($shape['columns'] as $column)
                                    <td class="aas-col-{{ $column }}"><span class="aps-shape {{ in_array($column, ['check', 'drag'], true) ? 'aas-list-check' : 'aas-label' }}"></span></td>
                                @endforeach
                            </tr></thead>
                            <tbody>
                                @for($row = 0; $row < $blockRows; $row++)
                                    <tr>
                                        @foreach($shape['columns'] as $column)
                                            <td class="aas-col-{{ $column }}">
                                                @if($column === 'actions')
                                                    <div class="aas-cell-actions">@for($i = 0; $i < $shape['actions']; $i++)<span class="aps-shape aas-list-row-button"></span>@endfor</div>
                                                @elseif(in_array($column, ['check', 'drag', 'dot', 'id', 'short-key', 'status', 'role'], true))
                                                    <span class="aps-shape aas-list-{{ $column }} {{ $column === 'role' && $row !== 0 ? 'aas-list-role-empty' : '' }}"></span>
                                                    @if($column === 'dot' && $list === 'lookup-categories')<span class="aps-shape aas-list-dot"></span>@endif
                                                @elseif($column === 'question' || $column === 'type')
                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span>@if($column === 'question' && $row % 3 === 2)<span class="aps-shape aas-cell"></span>@endif<span class="aps-shape aas-list-meta"></span></div>
                                                @elseif($column === 'copy' && $list === 'translations')
                                                    <div class="aas-list-lines"><span class="aps-shape aas-cell"></span>@if($row % 3 === 1)<span class="aps-shape aas-list-meta"></span>@endif</div>
                                                @else
                                                    <span class="aps-shape aas-cell {{ $column === 'key' ? 'aas-list-key' : '' }}"></span>
                                                @endif
                                            </td>
                                        @endforeach
                                    </tr>
                                @endfor
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach
            @if(in_array($list, ['translations', 'questions'], true))
                <div class="aas-pagination"><span class="aps-shape aas-list-button"></span><div class="aas-cell-actions">@for($i = 0; $i < 4; $i++)<span class="aps-shape aas-page-button"></span>@endfor</div></div>
            @endif
        </section>
    </template>
@endforeach
