function initDashboardActions() {
    const root = document.querySelector('.dashboard-ui-shell');
    if (!root || root.dataset.dashboardActionsReady === 'true') return;
    root.dataset.dashboardActionsReady = 'true';
    const search = root.querySelector('[data-dashboard-ui-search]');
    const rows = [...root.querySelectorAll('[data-dashboard-ui-task]')];
    const empty = root.querySelector('[data-dashboard-ui-search-empty]');
    search?.addEventListener('input', () => {
        const query = search.value.trim().toLocaleLowerCase();
        let visible = 0;
        rows.forEach(row => {
            const matches = !query || row.textContent.toLocaleLowerCase().includes(query);
            row.hidden = !matches;
            if (matches) visible++;
        });
        if (empty) empty.hidden = !query || visible > 0 || rows.length === 0;
    });

    root.querySelectorAll('[data-task-toggle]').forEach(form => {
        form.addEventListener('submit', async event => {
            event.preventDefault();
            const button = form.querySelector('button');
            if (button.disabled) return;
            button.disabled = true;
            button.setAttribute('aria-busy', 'true');
            try {
                const response = await fetch(form.action, {
                    method: 'POST', body: new FormData(form),
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                    credentials: 'same-origin'
                });
                if (!response.ok) throw new Error('Task save failed');
                const result = await response.json();
                if (!result.success) throw new Error('Task save failed');
                if (result.completion_notice) {
                    window.AuroraToast?.persistForReload(result.completion_notice, 'completion');
                }
                window.location.reload();
            } catch (e) {
                document.dispatchEvent(new CustomEvent('aurora:toast', { detail: { type: 'error', message: root.dataset.taskSaveError } }));
                button.disabled = false;
                button.removeAttribute('aria-busy');
            }
        });
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initDashboardActions, { once: true });
} else {
    initDashboardActions();
}
