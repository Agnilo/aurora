(() => {
    const mini = document.querySelector('[data-focus-mini]');
    if (!mini || mini.dataset.ready) return;
    mini.dataset.ready = '1';
    const page = document.querySelector('[data-focus-page]');
    const dashboard = document.querySelector('[data-focus-dashboard]');
    const labels = JSON.parse(mini.dataset.labels);
    const all = selector => [...document.querySelectorAll(selector)];
    const text = (selector, value) => all(selector).forEach(el => { const next = String(value); if (el.textContent !== next) el.textContent = next; });
    const hide = (selector, value) => all(selector).forEach(el => { if (el.hidden !== value) el.hidden = value; });
    const settingsForm = page?.querySelector('[data-focus-settings]');
    const task = page?.querySelector('[data-focus-task]');
    const category = page?.querySelector('[data-focus-category]');
    function createConfirmDialog() {
        const dialog = document.createElement('dialog');
        dialog.className = 'af-confirm-dialog';
        dialog.dataset.focusConfirm = '';
        dialog.setAttribute('aria-labelledby', 'af-confirm-title');
        dialog.setAttribute('aria-describedby', 'af-confirm-description');
        const title = document.createElement('h2');
        title.id = 'af-confirm-title';
        title.textContent = labels.stop;
        const description = document.createElement('p');
        description.id = 'af-confirm-description';
        description.textContent = labels.confirm_stop;
        const actions = document.createElement('div');
        actions.className = 'af-confirm-actions';
        for (const [value, label] of [['cancel', labels.cancel || '×'], ['stop', labels.stop]]) {
            const button = document.createElement('button');
            button.type = 'button';
            button.value = value;
            button.textContent = label;
            if (value === 'stop') button.className = 'af-confirm-primary';
            else button.autofocus = true;
            actions.append(button);
        }
        dialog.append(title, description, actions);
        return dialog;
    }
    const confirmDialog = document.querySelector('[data-focus-confirm]') || createConfirmDialog();
    document.body.append(confirmDialog);
    let confirmSessionId = null;
    function alignConfirm() {
        if (!confirmDialog.open) return;
        const column = document.querySelector('.dashboard-ui-main-column') || document.querySelector('.app-main');
        const rect = column?.getBoundingClientRect();
        const half = confirmDialog.getBoundingClientRect().width / 2;
        const center = rect ? rect.left + rect.width / 2 : document.documentElement.clientWidth / 2;
        const x = Math.max(half + 12, Math.min(document.documentElement.clientWidth - half - 12, center));
        confirmDialog.style.setProperty('--af-confirm-center', `${x}px`);
    }
    function confirmStop(active) {
        if (confirmDialog.open || !active) return;
        confirmSessionId = active.id;
        confirmDialog.showModal();
        alignConfirm();
    }
    function cancelStop() {
        confirmSessionId = null;
        if (confirmDialog.open) confirmDialog.close('cancel');
    }
    async function applyStop() {
        const id = confirmSessionId;
        if (id === null || busy) return;
        confirmSessionId = null;
        confirmDialog.close('stop');
        const active = state?.active;
        if (!active || active.id !== id) return;
        await send({ action: 'stop', id: active.id, revision: active.revision });
    }
    confirmDialog.querySelectorAll('button[value]').forEach(button => {
        button.type = 'button';
        button.addEventListener('click', event => {
            event.preventDefault();
            if (button.value === 'stop') applyStop();
            else cancelStop();
        });
    });
    confirmDialog.addEventListener('submit', event => {
        event.preventDefault();
        if (event.submitter?.value === 'stop') applyStop();
        else cancelStop();
    });
    confirmDialog.addEventListener('cancel', event => {
        event.preventDefault();
        cancelStop();
    });
    window.addEventListener('resize', alignConfirm);
    let state = null, mode = 'work', received = performance.now(), busy = false, syncing = null, dirty = false, retryAt = 0;
    const clock = seconds => `${String(Math.floor(seconds / 60)).padStart(2, '0')}:${String(seconds % 60).padStart(2, '0')}`;
    const format = seconds => seconds >= 60 || !seconds ? `${Math.floor(seconds / 60)} ${labels.minutes}` : `${seconds} ${labels.seconds}`;
    const remaining = () => state?.active ? Math.max(0, state.active.remaining - (state.active.status === 'running' ? Math.floor((performance.now() - received) / 1000) : 0)) : (state?.settings[mode + '_minutes'] ?? 25) * 60;
    function feedback(message, type = 'info') {
        if (window.AuroraToast?.show) window.AuroraToast.show(message, type);
        else if (page) { const el = page.querySelector('[data-focus-feedback]'); el.textContent = message; el.hidden = false; }
    }
    function render() {
        if (!state) return;
        const active = state.active;
        const running = active?.status === 'running';
        const paused = active?.status === 'paused';
        const currentMode = active?.mode ?? mode;
        const seconds = remaining();
        const planned = active?.planned_seconds ?? state.settings[currentMode + '_minutes'] * 60;
        const mainLabel = running ? labels.pause : paused ? labels.resume : labels.start;
        text('[data-focus-time]', clock(seconds));
        text('[data-focus-mini-time]', clock(active ? seconds : state.settings[state.next_mode + '_minutes'] * 60));
        text('[data-focus-mini-label]', paused ? labels.paused : active ? labels[currentMode] : labels.ready);
        text('[data-focus-mode-label]', labels[currentMode]);
        if (dashboard) {
            dashboard.dataset.mode = currentMode;
            text('[data-focus-dashboard-task]', active?.task_title || dashboard.dataset.freeLabel);
            hide('[data-focus-dashboard-task]', currentMode !== 'work');
            hide('[data-focus-dashboard-error]', true);
        }
        text('[data-focus-action-label]', mainLabel);
        hide('[data-focus-paused]', !paused);
        hide('[data-focus-play]', running);
        hide('[data-focus-pause]', !running);
        hide('.af-mini-action', !active);
        mini.hidden = !active;
        all('[data-focus-action="toggle"]').forEach(el => { el.disabled = busy || (!!active && seconds === 0) || (!active && dirty); if (el.getAttribute('aria-label') !== mainLabel) el.setAttribute('aria-label', mainLabel); });
        all('[data-focus-action="stop"]').forEach(el => { el.disabled = busy || !active; });
        all('[data-focus-mode]').forEach(el => { el.disabled = !!active || busy; const pressed = String(el.dataset.focusMode === currentMode); if (el.getAttribute('aria-pressed') !== pressed) el.setAttribute('aria-pressed', pressed); });
        all('[data-focus-ring]').forEach(el => { const dash = `${planned ? Math.max(0, 100 * seconds / planned) : 0} 100`; if (el.getAttribute('stroke-dasharray') !== dash) el.setAttribute('stroke-dasharray', dash); });
        hide('[data-focus-assignment]', currentMode !== 'work' || !!active);
        if (task) task.disabled = !!active || busy;
        if (category) { category.disabled = !!active || busy || !!task?.value; category.hidden = !!task?.value; }
        hide('[data-focus-category-label]', !!task?.value);
        hide('[data-focus-active-task]', !active || currentMode !== 'work');
        text('[data-focus-active-task]', active?.task_title ?? (task?.options[0]?.textContent || ''));
        const lastLink = page?.querySelector('[data-focus-last-link]');
        if (lastLink && state.last_work?.task_url) { lastLink.href = state.last_work.task_url; hide('[data-focus-last]', false); }
        else hide('[data-focus-last]', true);
        const completeForm = page?.querySelector('[data-focus-complete-task]');
        if (completeForm) { completeForm.hidden = !state.last_work?.complete_url; if (state.last_work?.complete_url) completeForm.action = state.last_work.complete_url; }
        text('[data-focus-today]', format(state.stats.today_seconds));
        text('[data-focus-week]', format(state.stats.week_seconds));
        text('[data-focus-rounds]', state.stats.today_rounds);
        text('[data-focus-round-label]', labels.round.replace(':count', state.round));
        all('[data-focus-round]').forEach(el => { el.classList.toggle('is-done', Number(el.dataset.focusRound) <= state.round); el.classList.toggle('is-next', Number(el.dataset.focusRound) === state.round + 1 && currentMode === 'work'); });
        if (settingsForm) [...settingsForm.elements].forEach(el => { el.disabled = !!active || busy; });
    }
    let historyRequest = 0;
    async function refreshHistory() {
        const block = page?.querySelector('[data-focus-history-block]');
        if (!block) return;
        const id = ++historyRequest;
        try {
            const url = new URL(location.href);
            url.hash = '';
            const response = await fetch(url.href, { credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'text/html' } });
            if (!response.ok || response.redirected) return;
            const parsed = new DOMParser().parseFromString(await response.text(), 'text/html');
            const replacement = parsed.querySelector('[data-focus-history-block]');
            if (replacement && id === historyRequest && block.isConnected) block.replaceWith(document.importNode(replacement, true));
        } catch { }
    }
    function accept(next) {
        const before = state?.active;
        if (!state || (before && !next.active) || (next.active && before?.id !== next.active.id)) mode = next.active?.mode ?? next.next_mode;
        const historyChanged = state && (state.stats.today_seconds !== next.stats.today_seconds
            || state.stats.week_seconds !== next.stats.week_seconds || state.stats.today_rounds !== next.stats.today_rounds
            || (before?.mode === 'work' && before.id !== next.active?.id));
        state = next; received = performance.now();
        if (historyChanged) refreshHistory();
        if (settingsForm && !dirty) for (const [key, value] of Object.entries(state.settings)) {
            const input = settingsForm.elements.namedItem(key);
            if (input && input.value !== String(value)) input.value = value;
        }
        if (state.finished || (before?.status === 'running' && !state.active && before.mode === 'work' && state.last_work?.id === before.id)) feedback(labels.finished, 'success');
        render();
    }
    async function request(command) {
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 15000);
        try {
            const response = await fetch(mini.dataset.endpoint, { method: 'POST', credentials: 'same-origin', cache: 'no-store', signal: controller.signal, headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': mini.dataset.csrf }, body: JSON.stringify(command) });
            if (!response.ok || response.redirected) throw new Error('request');
            const next = await response.json();
            if (!next || typeof next.now !== 'number' || !next.settings) throw new Error('response');
            if (command.action === 'settings' && !next.conflict) { dirty = false; feedback(labels.settings_saved, 'success'); }
            if (next.conflict && next.active) dirty = false;
            accept(next);
            if (next.conflict) feedback(labels.conflict, 'warning');
            retryAt = 0;
            return !next.conflict;
        } catch { retryAt = performance.now() + 15000; if (command.action !== 'sync' || state?.active) feedback(labels.error, 'error'); if (dashboard && !state) hide('[data-focus-dashboard-error]', false); return false; }
        finally { clearTimeout(timeout); }
    }
    function sync() {
        if (busy || syncing) return syncing;
        syncing = request({ action: 'sync' }).finally(() => { syncing = null; });
        return syncing;
    }
    async function send(command) {
        if (command.action === 'sync') return sync();
        if (busy) return false;
        busy = true; render();
        try {
            if (syncing) await syncing;
            return await request(command);
        } finally { busy = false; render(); }
    }
    document.addEventListener('click', event => {
        const button = event.target.closest('button[data-focus-action], button[data-focus-mode], button[data-focus-step]');
        if (!button || !state || busy || button.disabled) return;
        if (button.hasAttribute('data-focus-mode')) { mode = button.dataset.focusMode; render(); return; }
        if (button.hasAttribute('data-focus-step')) {
            const input = button.parentElement.querySelector('input');
            input.value = Math.max(Number(input.min), Math.min(Number(input.max), (Number(input.value) || 1) + Number(button.dataset.focusStep)));
            dirty = true; render(); return;
        }
        const active = state.active;
        if (button.dataset.focusAction === 'stop') {
            confirmStop(active);
        } else if (active) send({ action: active.status === 'running' ? 'pause' : 'resume', id: active.id, revision: active.revision });
        else if (!dirty) send({ action: 'start', mode, task_id: task?.value ? Number(task.value) : null, category_id: category?.value ? Number(category.value) : null });
    });
    task?.addEventListener('change', render);
    settingsForm?.addEventListener('input', () => { dirty = true; render(); });
    settingsForm?.addEventListener('submit', event => { event.preventDefault(); if (!settingsForm.reportValidity()) return; send({ action: 'settings', settings: Object.fromEntries([...new FormData(settingsForm)].map(([k, v]) => [k, Number(v)])) }); });
    if (page?.dataset.initial) { try { accept(JSON.parse(page.dataset.initial)); } catch { } }
    send({ action: 'sync' });
    setInterval(() => { render(); if (state?.active?.status === 'running' && remaining() === 0 && !busy && !syncing && performance.now() >= retryAt) send({ action: 'sync' }); }, 250);
    setInterval(() => { if (!document.hidden && !busy && !syncing && performance.now() >= retryAt) send({ action: 'sync' }); }, 20000);
    document.addEventListener('visibilitychange', () => { if (!document.hidden && !busy && !syncing) send({ action: 'sync' }); });
    window.addEventListener('pageshow', event => { if (event.persisted) send({ action: 'sync' }); });
})();
