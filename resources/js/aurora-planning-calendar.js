import { startFragmentSkeletons } from './fragment-skeletons.js';

(() => {
    const root = document.querySelector('[data-planning-calendar]');
    if (!root) return;
    const content = root.querySelector('[data-apc-content]');
    const feedback = root.querySelector('[data-apc-feedback]');
    let pending;
    async function navigate(url, push = true) {
        pending?.abort();
        const controller = new AbortController();
        pending = controller;
        feedback.hidden = true;
        content.setAttribute('aria-busy', 'true');
        const stopSkeleton = startFragmentSkeletons([
            [content.querySelector('.apc-grid'), 'calendar'],
            [content.querySelector('.apc-unscheduled-list'), 'rows'],
        ]);
        const timeout = setTimeout(() => controller.abort('timeout'), 15000);
        try {
            const response = await fetch(url, { headers: { 'X-Aurora-Planning-Calendar': '1' }, credentials: 'same-origin', signal: controller.signal });
            if (!response.ok || response.redirected) throw new Error('Calendar response');
            const documentFragment = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fragment = documentFragment.querySelector('[data-apc-fragment]');
            if (!fragment) throw new Error('Calendar fragment');
            if (controller.signal.aborted) return;
            content.replaceChildren(fragment);
            if (push && location.href !== url.href) history.pushState({ planningCalendar: true }, '', url.href);
            root.querySelector('[data-apc-heading]')?.focus({ preventScroll: true });
        } catch (error) {
            if (controller.signal.aborted && controller.signal.reason !== 'timeout') return;
            if (!push) { location.reload(); return; }
            feedback.textContent = root.dataset.error;
            feedback.hidden = false;
        } finally {
            clearTimeout(timeout);
            stopSkeleton();
            if (pending === controller) {
                content.removeAttribute('aria-busy');
                pending = null;
            }
        }
    }
    root.addEventListener('click', event => {
        const link = event.target.closest('a[data-apc-nav]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        const url = new URL(link.href);
        if (url.origin !== location.origin) return;
        event.preventDefault();
        navigate(url);
    });
    root.addEventListener('submit', event => {
        const form = event.target.closest('[data-apc-filter]');
        if (!form) return;
        event.preventDefault();
        const url = new URL(form.action);
        for (const [key, value] of new FormData(form)) if (value !== '') url.searchParams.set(key, value);
        navigate(url);
    });
    window.addEventListener('popstate', () => navigate(new URL(location.href), false));
})();
