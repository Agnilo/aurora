import '../css/frontend/layout/portal-brand.css';

function initDashboardBrand(doc) {
    const topbar = doc.querySelector('.dashboard-ui-topbar');
    const brand = doc.querySelector('.app-header .app-logo');
    if (!topbar || !brand || topbar.querySelector('.dashboard-ui-topbar-brand')) return;

    const dashboardBrand = brand.cloneNode(true);
    dashboardBrand.classList.remove('app-logo');
    dashboardBrand.classList.add('dashboard-ui-topbar-brand');
    dashboardBrand.removeAttribute('id');
    topbar.prepend(dashboardBrand);
}

export function initPortalSidebar(doc = document) {
    const toggle = doc.querySelector('[data-rail-toggle]');
    if (!toggle) return;
    initDashboardBrand(doc);
    if (toggle.dataset.ready === 'true') return;
    toggle.dataset.ready = 'true';
    const root = doc.documentElement;

    function syncToggle() {
        const expanded = root.dataset.auroraSidebar === 'expanded';
        const label = expanded ? toggle.dataset.collapseLabel : toggle.dataset.expandLabel;
        toggle.setAttribute('aria-expanded', String(expanded));
        toggle.setAttribute('aria-label', label);
        toggle.setAttribute('title', label);
    }

    syncToggle();
    toggle.hidden = false;
    toggle.addEventListener('click', () => {
        root.dataset.auroraSidebar = root.dataset.auroraSidebar === 'expanded' ? 'collapsed' : 'expanded';
        syncToggle();
        try {
            doc.defaultView.localStorage.setItem('aurora.sidebar', root.dataset.auroraSidebar);
        } catch { }
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', () => initPortalSidebar(), { once: true });
} else {
    initPortalSidebar();
}
