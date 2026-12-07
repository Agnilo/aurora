import { startFragmentSkeletons } from './fragment-skeletons.js';
import { sameNavigationPage } from './localized-navigation.js';

(() => {
    'use strict';

    const root = document.querySelector('[data-progress-page]');
    if (!root || root.dataset.progressReady === 'true') return;
    root.dataset.progressReady = 'true';

    let pending = false;

    root.addEventListener('click', async event => {
        const link = event.target.closest('a[data-progress-control]');
        if (!link || !root.contains(link) || event.defaultPrevented || event.button !== 0
            || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey
            || (link.target && link.target !== '_self') || link.hasAttribute('download')) return;

        const target = new URL(link.href, window.location.href);
        if (!sameNavigationPage(target, new URL(window.location.href))
            || !target.searchParams.has('period') || !target.searchParams.has('date')) return;

        event.preventDefault();
        if (pending) return;
        if (target.href === window.location.href) return;
        pending = true;

        const fragments = Array.from(root.querySelectorAll('[data-progress-fragment]'));
        const controls = root.querySelector('.ap-progress-period-controls');
        const controlKey = link.dataset.progressControl;
        const controller = new AbortController();
        const timeout = window.setTimeout(() => controller.abort(), 15000);

        fragments.forEach(fragment => fragment.setAttribute('aria-busy', 'true'));
        controls?.setAttribute('aria-busy', 'true');
        const entries = fragments.flatMap(fragment => {
            const key = fragment.dataset.progressFragment;
            if (key === 'toolbar') return [];
            if (key === 'insights') return [...fragment.querySelectorAll('.ap-insight')].map(panel => [panel, 'chart']);
            return [[fragment, key === 'activity' ? 'activity' : 'rows']];
        });
        const stopSkeleton = startFragmentSkeletons(entries);

        try {
            const response = await fetch(target.href, {
                headers: { Accept: 'text/html' },
                credentials: 'same-origin',
                cache: 'no-store',
                signal: controller.signal,
            });
            if (!response.ok) throw new Error('Request failed');

            const result = new URL(response.url || target.href, target.href);
            if (result.origin !== target.origin || result.pathname !== target.pathname) {
                throw new Error('Unexpected redirect');
            }
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const incoming = html.querySelector('[data-progress-page]');
            if (!incoming) throw new Error('Missing progress page');

            const replacements = fragments.map(current => {
                const key = current.dataset.progressFragment;
                const next = incoming.querySelector(`[data-progress-fragment="${key}"]`);
                if (!next) throw new Error('Missing progress fragment');
                next.querySelectorAll('script').forEach(script => script.remove());
                return [current, document.importNode(next, true)];
            });

            // Validate every fragment before replacing any of them.
            const restoreFocus = controls?.contains(document.activeElement);
            replacements.forEach(([current, next]) => current.replaceWith(next));
            try {
                window.history.replaceState(window.history.state, '', result.href);
            } catch { }

            if (restoreFocus) {
                const nextControls = root.querySelector('.ap-progress-period-controls');
                const nextLink = nextControls?.querySelector(`[data-progress-control="${controlKey}"]`)
                    || nextControls?.querySelector('[aria-current="page"]');
                nextLink?.focus({ preventScroll: true });
            }
        } catch (error) {
            const message = root.dataset.progressError;
            if (message) {
                if (window.AuroraToast?.show) {
                    window.AuroraToast.show(message, 'error');
                } else {
                    window.alert(message);
                }
            }
        } finally {
            window.clearTimeout(timeout);
            stopSkeleton();
            fragments.forEach(fragment => fragment.removeAttribute('aria-busy'));
            controls?.removeAttribute('aria-busy');
            pending = false;
        }
    });
})();
