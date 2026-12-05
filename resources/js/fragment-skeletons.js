// Delayed placeholders for server-rendered AJAX fragments. Never delay a response.
const active = new WeakMap();
const DELAY = 160;

function shape(parent, classes = '') {
    const node = document.createElement('span');
    node.className = `aps-shape ${classes}`.trim();
    parent.append(node);
    return node;
}

function placeholder(kind) {
    const overlay = document.createElement('div');
    overlay.className = `aurora-fragment-skeleton aurora-fragment-skeleton--${kind}`;
    overlay.setAttribute('aria-hidden', 'true');
    if (kind === 'calendar' || kind === 'week' || kind === 'habits') {
        const grid = document.createElement('div');
        grid.className = `afs-grid afs-grid--${kind}`;
        const count = kind === 'calendar' ? 35 : kind === 'habits' ? 24 : 7;
        for (let i = 0; i < count; i++) shape(grid, 'afs-cell');
        overlay.append(grid);
    } else if (kind === 'activity' || kind === 'chart') {
        if (kind === 'activity') {
            const metrics = document.createElement('div');
            metrics.className = 'afs-metrics';
            for (let i = 0; i < 3; i++) shape(metrics, 'afs-metric');
            overlay.append(metrics);
        }
        const chart = document.createElement('div');
        chart.className = 'afs-bars';
        for (let i = 0; i < 7; i++) shape(chart, 'aps-chart-bar');
        overlay.append(chart);
    } else {
        for (let i = 0; i < 4; i++) {
            const row = document.createElement('div');
            row.className = 'afs-row';
            shape(row, 'afs-dot');
            shape(row, 'afs-line');
            shape(row, 'afs-end');
            overlay.append(row);
        }
    }
    return overlay;
}

export function startFragmentSkeleton(target, kind = 'rows') {
    if (!target) return () => {};
    active.get(target)?.();
    let overlay;
    let previous = [];
    let stopped = false;
    const stop = () => {
        if (stopped) return;
        stopped = true;
        clearTimeout(timer);
        if (overlay) {
            overlay.remove();
            target.classList.remove('aurora-fragment-skeleton-active');
            for (const [child, wasInert] of previous) child.inert = wasInert;
        }
        if (active.get(target) === stop) active.delete(target);
    };
    const timer = setTimeout(() => {
        // Never hide a focused control or change its focus during a request.
        if (!target.isConnected || target.contains(document.activeElement)) return;
        previous = [...target.children].map(child => [child, child.inert]);
        overlay = placeholder(kind);
        for (const [child] of previous) child.inert = true;
        target.append(overlay);
        target.classList.add('aurora-fragment-skeleton-active');
    }, DELAY);
    active.set(target, stop);
    return stop;
}

export function startFragmentSkeletons(entries) {
    const stops = entries.map(([target, kind]) => startFragmentSkeleton(target, kind));
    return () => stops.forEach(stop => stop());
}
