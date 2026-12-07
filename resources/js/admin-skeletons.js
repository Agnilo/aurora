import adminSkeletonMarkup from './generated/admin-skeletons.json';

// Native admin GET navigation only. Never intercept requests or mutations.
const listPaths = new Set([
    'users', 'translations', 'translation-groups', 'languages', 'preferences/questions',
    'gamification/levels', 'gamification/xp-rules', 'gamification/streak-rewards',
    'gamification/badges', 'gamification/badge-categories',
    'gamification/mascot-items',
]);

export function adminSkeletonKind(target, base, localizedSegments = {}) {
    if (target.origin !== base.origin || target.hash) return null;
    const normalize = path => path.replace(/\/+$/, '').split('/').map(part => Object.hasOwn(localizedSegments, part) ? localizedSegments[part] : part).join('/');
    const prefix = normalize(base.pathname);
    const pathname = normalize(target.pathname);
    if (pathname === prefix) return 'dashboard';
    if (!pathname.startsWith(`${prefix}/`)) return null;
    const path = pathname.slice(prefix.length + 1);
    if (path === 'gamification') return 'game-dashboard';
    if (path === 'lookups') {
        const section = target.searchParams.get('section');
        return section === 'categories' ? 'list-lookup-categories' : section === 'tasks' ? 'list-lookup-tasks' : 'list-lookup-goals';
    }
    if (path === 'gamification/mascot-items/defaults') return 'mascot-defaults';
    if (/^gamification\/mascot-items\/(?:create|[^/]+\/edit)$/.test(path)) return 'mascot-editor';
    if (/^gamification\/coin-rewards\/[^/]+\/edit$/.test(path)) return 'form';
    if (path === 'gamification/coin-rewards' || path === 'gamification/coin-rewards/edit') return 'game-coin-rewards';
    if (path === 'gamification/streak-rewards') return 'game-streak-rewards';
    if (/^gamification\/xp-rules\/bonus\/[^/]+\/edit$/.test(path)) return 'form';
    const feature = /^gamification\/(levels|xp-rules|mascot-items|badges)$/.exec(path);
    if (feature) return `game-${feature[1]}`;
    const refinedLists = {
        users: 'list-users',
        translations: 'list-translations',
        'translation-groups': 'list-translation-groups',
        languages: 'list-languages',
        'preferences/questions': 'list-questions',
        'gamification/badge-categories': 'list-badge-categories',
    };
    if (Object.hasOwn(refinedLists, path)) return refinedLists[path];
    if (listPaths.has(path)) return 'table';
    if (/^lookups\/[^/]+\/(?:create\/[^/]+|[^/]+\/[^/]+\/edit)$/.test(path)) return 'form';
    for (const list of listPaths) {
        if (!path.startsWith(`${list}/`)) continue;
        const tail = path.slice(list.length + 1);
        if (tail === 'create' || /^[^/]+\/edit$/.test(tail) || (list === 'translations' && /^[^/]+\/[^/]+\/edit$/.test(tail))) return 'form';
    }
    return null;
}

export function initAdminSkeletons(doc = document) {
    const win = doc.defaultView;
    const main = doc.querySelector('#admin-main');
    const host = main?.querySelector('[data-admin-skeleton-host]');
    const container = host?.parentElement;
    if (!host || !container || host.dataset.adminSkeletonReady) return;
    host.dataset.adminSkeletonReady = '1';
    const base = new URL(host.dataset.adminBase, win.location.href);
    const localizedSegments = JSON.parse(host.dataset.adminRouteMap || '{}');
    const templates = new Map(Object.entries(adminSkeletonMarkup));
    let delay, recovery, previousBusy, scroll, focus;
    let active = false;

    function clear(restore = false) {
        win.clearTimeout(delay);
        win.clearTimeout(recovery);
        if (!active) return;
        active = false;
        container.removeAttribute('data-admin-skeleton-loading');
        if (previousBusy === null) main.removeAttribute('aria-busy');
        else main.setAttribute('aria-busy', previousBusy);
        host.hidden = true;
        host.replaceChildren();
        if (restore && scroll) {
            if (focus?.isConnected && doc.activeElement === doc.body) focus.focus({ preventScroll: true });
            win.scrollTo(scroll.x, scroll.y);
        }
        scroll = null;
        focus = null;
    }

    function schedule(url) {
        clear(true);
        if (url.href === win.location.href) return;
        const template = templates.get(adminSkeletonKind(url, base, localizedSegments));
        if (!template) return;
        delay = win.setTimeout(() => {
            previousBusy = main.getAttribute('aria-busy');
            scroll = { x: win.scrollX, y: win.scrollY };
            focus = doc.activeElement;
            const fragment = doc.createElement('template');
            fragment.innerHTML = template;
            host.replaceChildren(fragment.content);
            host.hidden = false;
            main.setAttribute('aria-busy', 'true');
            container.setAttribute('data-admin-skeleton-loading', '');
            active = true;
            win.scrollTo(0, 0);
            recovery = win.setTimeout(() => clear(true), 12000);
        }, 160);
    }

    win.addEventListener('click', event => {
        if (event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const link = event.target.closest?.('a[href]');
        if (!link || link.hasAttribute('download') || (link.target && link.target !== '_self') || link.hasAttribute('data-bs-toggle')) return;
        schedule(new URL(link.href, win.location.href));
    });
    win.addEventListener('submit', event => {
        const form = event.target;
        if (event.defaultPrevented || form.tagName !== 'FORM') return;
        const submitter = event.submitter;
        const method = submitter?.getAttribute('formmethod') || form.method;
        const target = submitter?.getAttribute('formtarget') || form.target;
        if (method.toLowerCase() !== 'get' || (target && target !== '_self')) return;
        const action = submitter?.getAttribute('formaction') || form.action;
        const url = new URL(action, win.location.href);
        if (!adminSkeletonKind(url, base, localizedSegments)) return;
        const fields = new FormData(form, submitter || undefined);
        if (fields.has('_method')) return;
        url.search = new URLSearchParams(fields).toString();
        schedule(url);
    });
    win.addEventListener('pagehide', () => clear(true));
    win.addEventListener('pageshow', () => clear());
    win.addEventListener('keydown', event => { if (event.key === 'Escape') clear(true); });
}

if (typeof document !== 'undefined') initAdminSkeletons();
