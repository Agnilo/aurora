import pageSkeletonMarkup from './generated/page-skeletons.json';

// Native navigation only: never replace history, fetch a second page, or hold back ready content.
const main = document.querySelector('#main.app-main');
const host = main?.querySelector('[data-page-skeleton-host]');
if (main && host) {
    let showTimer;
    let recoveryTimer;
    let previousBusy = null;
    let active = false;
    let scrollBefore = null;
    const formRoutes = JSON.parse(host.dataset.formRoutes || '{}');
    const templates = new Map(Object.entries(pageSkeletonMarkup).map(([name, html]) => [name, { html, formRoute: formRoutes[name] }]));

    // Match only the six named Laravel form routes rendered by the server.
    function resolveFormSkeleton(destination) {
        const marker = '__aurora_record__';
        for (const template of templates.values()) {
            if (!template.formRoute) continue;
            const path = new URL(template.formRoute, window.location.href).pathname;
            if (!path.includes(marker)) {
                if (destination.pathname === path) return template;
                continue;
            }
            const [prefix, suffix] = path.split(marker);
            if (!destination.pathname.startsWith(prefix) || !destination.pathname.endsWith(suffix)) continue;
            const record = destination.pathname.slice(prefix.length, destination.pathname.length - suffix.length);
            if (record && !record.includes('/') && !/%2f/i.test(record)) return template;
        }
        return null;
    }

    function clearLoading(restoreScroll = false) {
        window.clearTimeout(showTimer);
        window.clearTimeout(recoveryTimer);
        if (!active) return;
        active = false;
        main.removeAttribute('data-page-skeleton-loading');
        if (previousBusy === null) main.removeAttribute('aria-busy');
        else main.setAttribute('aria-busy', previousBusy);
        host.hidden = true;
        host.replaceChildren();
        if (restoreScroll && scrollBefore) window.scrollTo(scrollBefore.x, scrollBefore.y);
        scrollBefore = null;
    }

    function showLoading(template) {
        previousBusy = main.getAttribute('aria-busy');
        scrollBefore = { x: window.scrollX, y: window.scrollY };
        document.querySelector('dialog#plan-chooser[open]')?.close();
        const fragment = document.createElement('template');
        fragment.innerHTML = template.html;
        host.replaceChildren(fragment.content);
        host.hidden = false;
        main.setAttribute('aria-busy', 'true');
        main.setAttribute('data-page-skeleton-loading', '');
        active = true;
        window.scrollTo(0, 0);
        // Recover if native navigation is canceled or never commits.
        recoveryTimer = window.setTimeout(() => clearLoading(true), 12000);
    }

    window.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return;
        if (!(event.target instanceof Element)) return;
        const link = event.target.closest('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self')) return;
        const destination = new URL(link.href, window.location.href);
        if (destination.origin !== window.location.origin || destination.href === window.location.href || (destination.hash && destination.pathname === window.location.pathname && destination.search === window.location.search)) return;
        const template = templates.get(link.dataset.pageSkeleton) || resolveFormSkeleton(destination);
        if (!template) return;
        clearLoading(true);
        // A fast response replaces the old document before this timer is needed.
        showTimer = window.setTimeout(() => showLoading(template), 160);
    });
    // Google Calendar POST navigation (stage 6).
    window.addEventListener('submit', event => {
        if (event.defaultPrevented || !(event.target instanceof HTMLFormElement)) return;
        const form = event.target;
        const page = form.closest('.agc-page');
        if (!page || form.method.toLowerCase() !== 'post' || (form.target && form.target !== '_self')) return;
        const destination = new URL(form.action, window.location.href);
        if (destination.origin !== window.location.origin) return;
        const connected = page.querySelector('.agc-connection[data-connected="true"]') !== null;
        const template = templates.get(connected ? 'google-calendar' : 'google-calendar-disconnected');
        if (!template) return;
        clearLoading(true);
        showTimer = window.setTimeout(() => showLoading(template), 160);
    });
    window.addEventListener('pagehide', () => clearLoading(true));
    window.addEventListener('pageshow', () => clearLoading());
    window.addEventListener('keydown', event => {
        if (event.key === 'Escape') clearLoading(true);
    });
}
