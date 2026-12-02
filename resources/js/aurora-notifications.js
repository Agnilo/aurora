(() => {
    const root = document.querySelector('[data-inbox]');
    if (!root) return;

    const list = root.querySelector('[data-inbox-list]');
    const count = root.querySelector('[data-inbox-count]');
    const toggle = root.querySelector('#aurora-inbox-toggle');
    const accessibleName = root.querySelector('[data-inbox-accessible-name]');
    const menu = root.querySelector('.aurora-inbox-menu');
    const account = document.querySelector('.aurora-rail-account');
    const dashboardActions = document.querySelector('.dashboard-ui-topbar .dashboard-ui-topbar-end');
    const originalParent = root.parentElement;
    const originalNext = root.nextElementSibling;
    const desktop = window.matchMedia('(min-width: 721px)');
    const label = document.createElement('span');
    label.className = 'aurora-rail-label aurora-inbox-rail-label';
    label.textContent = root.dataset.label;
    label.setAttribute('aria-hidden', 'true');
    toggle.insertBefore(label, count);
    toggle.title = root.dataset.label;

    function positionInbox() {
        const inRail = desktop.matches && account;
        const target = inRail ? account : (dashboardActions || originalParent);
        if (!target) return;

        if (root.parentElement !== target) {
            window.bootstrap?.Dropdown.getInstance(toggle)?.hide();
            window.bootstrap?.Dropdown.getInstance(toggle)?.dispose();
            if (inRail) {
                target.prepend(root);
            } else if (target === dashboardActions) {
                const profile = target.querySelector('#dashboard-ui-user-menu')?.closest('.dropdown');
                target.insertBefore(root, profile?.parentElement === target ? profile : null);
            } else {
                target.insertBefore(root, originalNext?.parentElement === target ? originalNext : null);
            }
        }
        root.classList.toggle('dropend', Boolean(inRail));
        root.classList.toggle('dropdown', !inRail);
        menu.classList.toggle('dropdown-menu-end', !inRail);
    }

    positionInbox();
    desktop.addEventListener('change', positionInbox);
    let filter = 'all';
    let sequence = 0;
    let lastRefresh = 0;
    let writing = false;

    async function update(url = root.dataset.preview, method = 'GET', body = null) {
        const seq = ++sequence;
        const endpoint = new URL(url, location.origin);
        endpoint.searchParams.set('filter', filter);
        list.setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(endpoint, {
                method, body, credentials: 'same-origin', headers: {
                    Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': root.dataset.csrf
                }
            });
            if (response.status === 429 && method === 'POST' && url === root.dataset.refresh) {
                return update();
            }
            if (!response.ok) throw new Error('Inbox');
            const data = await response.json();
            if (seq !== sequence) return;
            const unread = Number(data.unread) || 0;
            count.hidden = !unread;
            count.textContent = unread > 99 ? '99+' : String(unread);
            if (accessibleName) accessibleName.textContent = `${root.dataset.label} (${unread})`;
            list.innerHTML = data.html;
            const readAll = root.querySelector('form[data-inbox-action] button');
            if (readAll) readAll.disabled = !unread;
        } catch {
            if (seq !== sequence) return;
            const p = document.createElement('p');
            p.className = 'aurora-inbox-empty';
            p.textContent = root.dataset.error;
            list.replaceChildren(p);
        } finally {
            if (seq === sequence) list.setAttribute('aria-busy', 'false');
        }
    }

    function refresh() {
        if (writing) return;
        if (Date.now() - lastRefresh < 60000) return update();
        lastRefresh = Date.now();
        return update(root.dataset.refresh, 'POST');
    }

    root.addEventListener('click', event => {
        const button = event.target.closest('[data-inbox-filter]');
        if (!button || writing) return;
        filter = button.dataset.inboxFilter;
        root.querySelectorAll('[data-inbox-filter]').forEach(item => item.setAttribute('aria-pressed', String(item === button)));
        update();
    });
    root.addEventListener('submit', async event => {
        const form = event.target;
        if (!form.matches('[data-inbox-action]')) return;
        event.preventDefault();
        if (writing) return;
        writing = true;
        const button = form.querySelector('button');
        if (button) button.disabled = true;
        try { await update(form.action, 'POST', new FormData(form)); }
        finally { writing = false; if (button?.isConnected) button.disabled = form.closest('.aurora-inbox-tools') ? count.hidden : false; }
    });
    toggle.addEventListener('show.bs.dropdown', refresh);
    document.addEventListener('visibilitychange', () => { if (!document.hidden) refresh(); });
    refresh();
    setInterval(() => { if (!document.hidden && !writing) update(); }, 60000);
})();
