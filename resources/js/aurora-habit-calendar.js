import { startFragmentSkeletons } from './fragment-skeletons.js';

(() => {
    const root = document.querySelector('[data-habit-calendar]');
    if (!root || root.dataset.ready) return;
    root.dataset.ready = '1';
    const content = root.querySelector('[data-habit-calendar-content]');
    const feedback = root.querySelector('[data-calendar-feedback]');
    const weekParam = root.dataset.weekParam || 'week';
    const onDashboard = weekParam === 'habit_week';
    let controller;
    let sequence = 0;
    let desiredUrl = new URL(window.location.href);

    function updateListLinks(fragment) {
        document.querySelectorAll('[data-habit-list] a[href]').forEach(link => {
            const url = new URL(link.href, location.href);
            if (url.origin !== location.origin || url.pathname !== location.pathname || url.searchParams.get('tab') !== 'habits') return;
            url.searchParams.set('week', fragment.dataset.week);
            if (link.hasAttribute('data-habit-filter')) url.searchParams.delete('calendar_page');
            else url.searchParams.set('calendar_page', fragment.dataset.calendarPage);
            link.href = url.href;
        });
    }

    function updateDashboardLinks(fragment) {
        document.querySelectorAll('.dashboard-ui-task-tabs a, .dashboard-ui-weekly .dashboard-ui-calendar-navigation a').forEach(link => {
            const url = new URL(link.href, location.href);
            if (url.origin !== location.origin || url.pathname !== location.pathname) return;
            url.searchParams.set(weekParam, fragment.dataset.week);
            url.searchParams.set('calendar_page', fragment.dataset.calendarPage);
            link.href = url.href;
        });
    }

    function mergeDashboardUrl(target) {
        const url = new URL(location.href);
        for (const key of [weekParam, 'calendar_page']) {
            if (target.searchParams.has(key)) url.searchParams.set(key, target.searchParams.get(key));
            else url.searchParams.delete(key);
        }
        return url;
    }

    async function load(url, focusKey = null, showSkeleton = true) {
        if (url.origin !== location.origin || url.pathname !== location.pathname) return;
        if (onDashboard) url = mergeDashboardUrl(url);
        desiredUrl = new URL(url.href);
        const id = ++sequence;
        controller?.abort();
        controller = new AbortController();
        const signal = controller.signal;
        const timeout = setTimeout(() => { if (id === sequence) controller.abort(); }, 15000);
        content.setAttribute('aria-busy', 'true');
        feedback.hidden = true;
        const stopSkeleton = showSkeleton ? startFragmentSkeletons([
            [content.querySelector('.ahc-scroll'), 'habits'],
            [content.querySelector('.ahc-weekly-list'), 'rows'],
        ]) : () => {};
        try {
            const response = await fetch(url.href, {
                headers: { Accept: 'text/html', 'X-Aurora-Habit-Calendar': '1' },
                credentials: 'same-origin', cache: 'no-store', signal,
            });
            if (!response.ok || response.redirected) throw new Error('Calendar request failed');
            const html = new DOMParser().parseFromString(await response.text(), 'text/html');
            const fragment = html.querySelector('[data-calendar-fragment]');
            if (id !== sequence) return;
            if (!fragment) throw new Error('Missing calendar fragment');
            fragment.querySelectorAll('script').forEach(script => script.remove());
            const active = document.activeElement;
            const quantityKey = content.contains(active) && active.matches('button[name="direction"]')
                ? active.closest('[data-quantity-control]')?.dataset.key : null;
            const direction = quantityKey ? active.value : null;
            content.replaceChildren(document.importNode(fragment, true));
            if (quantityKey) {
                const group = [...content.querySelectorAll('[data-quantity-control]')].find(el => el.dataset.key === quantityKey);
                const buttons = [...(group?.querySelectorAll('button[name="direction"]:not(:disabled)') || [])];
                (buttons.find(button => button.value === direction) || buttons[0])?.focus({ preventScroll: true });
            }
            url.searchParams.set(weekParam, fragment.dataset.week);
            url.searchParams.set('calendar_page', fragment.dataset.calendarPage);
            if (onDashboard) url = mergeDashboardUrl(url);
            desiredUrl = new URL(url.href);
            try { history.replaceState(history.state, '', url.href); } catch { }
            if (onDashboard) updateDashboardLinks(fragment);
            else updateListLinks(fragment);
            if (focusKey) {
                const next = [...content.querySelectorAll('[data-calendar-nav]')].find(link => link.dataset.calendarNav === focusKey);
                (next || content.querySelector(`[name="${weekParam}"]`))?.focus({ preventScroll: true });
            }
        } catch (error) {
            if (id !== sequence) return;
            desiredUrl = new URL(location.href);
            const message = root.dataset.error;
            if (window.AuroraToast?.show) window.AuroraToast.show(message, 'error');
            else { feedback.textContent = message; feedback.hidden = false; }
        } finally {
            clearTimeout(timeout);
            stopSkeleton();
            if (id === sequence) content.removeAttribute('aria-busy');
        }
    }

    root.addEventListener('click', event => {
        const link = event.target.closest('a[data-calendar-nav]');
        if (!link || event.defaultPrevented || event.button !== 0 || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
        event.preventDefault();
        load(new URL(link.href), link.dataset.calendarNav);
    });

    function selectDate(form) {
        if (!form.checkValidity()) return;
        const url = new URL(form.action, location.href);
        url.search = new URLSearchParams(new FormData(form)).toString();
        load(url);
    }

    root.addEventListener('submit', event => {
        if (!event.target.matches('[data-calendar-date-form]')) return;
        event.preventDefault();
        selectDate(event.target);
    });
    root.addEventListener('change', event => {
        if (!event.target.matches(`[data-calendar-date-form] [name="${weekParam}"]`)) return;
        if (onDashboard) event.stopPropagation();
        selectDate(event.target.form);
    });
    const initial = content.querySelector('[data-calendar-fragment]');
    if (initial && onDashboard) {
        desiredUrl.searchParams.set(weekParam, initial.dataset.week);
        desiredUrl.searchParams.set('calendar_page', initial.dataset.calendarPage);
        updateDashboardLinks(initial);
    }
    document.addEventListener('aurora:quantity-updated', () => load(new URL(desiredUrl.href), null, false));
})();
