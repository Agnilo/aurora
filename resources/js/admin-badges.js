(() => {
    const form = document.querySelector('[data-badge-bulk]');
    if (!form) return;
    const checks = [...document.querySelectorAll('[data-item-check]')];
    const all = document.querySelector('[data-select-page]');
    const count = form.querySelector('[data-selected-count]');
    const scope = form.querySelector('[data-selection-scope]');
    const action = form.querySelector('[data-bulk-action]');
    const submit = form.querySelector('[data-bulk-submit]');
    const clear = form.querySelector('[data-clear-selection]');
    const selectFiltered = form.querySelector('[data-select-filtered]');
    const blocked = form.querySelector('[data-bulk-blocked]');
    let submitting = false;
    let confirming = false;
    const sync = () => {
        const filtered = scope.value === 'filtered';
        const selected = filtered ? Number(form.dataset.total) : checks.filter(check => check.checked).length;
        form.classList.toggle('d-none', selected === 0);
        form.classList.toggle('d-flex', selected > 0);
        count.textContent = String(selected);
        if (selected === 0) action.value = '';
        for (const check of checks) check.disabled = filtered;
        all.checked = filtered || (selected > 0 && selected === checks.length);
        all.indeterminate = !filtered && selected > 0 && selected < checks.length;
        all.disabled = !checks.length;
        if (selectFiltered) {
            selectFiltered.setAttribute('aria-pressed', String(filtered));
            selectFiltered.disabled = filtered;
        }
        const hasProtected = filtered ? Number(form.dataset.protectedCount) > 0 : checks.some(check => check.checked && check.dataset.cannotDelete === 'true');
        const blockedDelete = selected > 0 && action.value === 'delete' && hasProtected;
        blocked.hidden = !blockedDelete;
        submit.disabled = submitting || confirming || !selected || !action.value || blockedDelete;
        clear.disabled = !selected;
    };
    checks.forEach(check => check.addEventListener('change', sync));
    all.addEventListener('change', () => {
        scope.value = 'page';
        checks.forEach(check => { check.checked = all.checked; });
        sync();
    });
    selectFiltered?.addEventListener('click', () => {
        scope.value = 'filtered';
        checks.forEach(check => { check.checked = true; });
        sync();
    });
    clear.addEventListener('click', () => {
        scope.value = 'page';
        checks.forEach(check => { check.checked = false; });
        sync();
        all.focus();
    });
    action.addEventListener('change', sync);
    const signature = () => JSON.stringify([scope.value, action.value, checks.filter(check => check.checked).map(check => check.value)]);
    form.addEventListener('submit', async event => {
        event.preventDefault();
        sync();
        if (submit.disabled) return;
        const before = signature();
        const selectedAction = action.value;
        const message = { delete: form.dataset.deleteConfirm, draft: form.dataset.draftConfirm, publish: form.dataset.publishConfirm }[selectedAction];
        confirming = true;
        sync();
        let accepted = false;
        try {
            accepted = await window.auroraAdminConfirm(message, { danger: selectedAction === 'delete' });
        } finally {
            confirming = false;
            sync();
        }
        if (!accepted || signature() !== before || submit.disabled || !form.reportValidity()) return;
        submitting = true;
        sync();
        HTMLFormElement.prototype.submit.call(form);
    });
    window.addEventListener('pageshow', () => { submitting = false; confirming = false; sync(); });
    sync();
})();
