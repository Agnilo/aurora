(() => {
    const form = document.querySelector('[data-mascot-bulk]');
    if (!form) return;
    const checks = [...document.querySelectorAll('[data-item-check]:not(:disabled)')];
    const all = document.querySelector('[data-select-page]');
    const count = form.querySelector('[data-selected-count]');
    const action = form.querySelector('[data-bulk-action]');
    const priceBox = form.querySelector('[data-bulk-price]');
    const price = priceBox.querySelector('input');
    const compatibilityBox = form.querySelector('[data-bulk-compatibility]');
    const compatibility = compatibilityBox.querySelector('select');
    const submit = form.querySelector('[data-bulk-submit]');
    const clear = form.querySelector('[data-clear-selection]');
    const sync = () => {
        const selected = checks.filter(check => check.checked).length;
        count.textContent = String(selected);
        form.classList.toggle('d-none', selected === 0);
        form.classList.toggle('d-flex', selected > 0);
        if (selected === 0) {
            action.value = '';
            price.value = '';
            compatibility.value = '';
        }
        all.checked = selected > 0 && selected === checks.length;
        all.indeterminate = selected > 0 && selected < checks.length;
        all.disabled = !checks.length;
        action.disabled = selected === 0;
        priceBox.hidden = action.value !== 'price';
        price.disabled = priceBox.hidden;
        price.required = !priceBox.hidden;
        compatibilityBox.hidden = action.value !== 'compatibility';
        compatibility.disabled = compatibilityBox.hidden;
        compatibility.required = !compatibilityBox.hidden;
        const blockedDelete = action.value === 'delete' && checks.some(check => check.checked && check.dataset.cannotDelete === 'true');
        submit.disabled = selected === 0 || !action.value || blockedDelete || (!priceBox.hidden && !price.checkValidity()) || (!compatibilityBox.hidden && !compatibility.checkValidity());
        form.querySelector('[data-bulk-blocked]').hidden = !blockedDelete;
        clear.disabled = selected === 0;
    };
    for (const check of checks) check.addEventListener('change', sync);
    all.addEventListener('change', () => { for (const check of checks) check.checked = all.checked; sync(); });
    clear.addEventListener('click', () => { for (const check of checks) check.checked = false; sync(); all.focus(); });
    action.addEventListener('change', sync);
    price.addEventListener('input', sync);
    compatibility.addEventListener('change', sync);
    let submitting = false;
    form.addEventListener('submit', async event => {
        sync();
        if (submitting || submit.disabled) { event.preventDefault(); return; }
        const selectedAction = action.value;
        const message = { delete: form.dataset.deleteConfirm, draft: form.dataset.draftConfirm, price: form.dataset.priceConfirm }[selectedAction];
        if (!message) { submitting = true; return; }
        event.preventDefault();
        const selectedIds = checks.filter(check => check.checked).map(check => check.value).join(',');
        const selectedPrice = price.value;
        if (!await window.auroraAdminConfirm(message, { danger: selectedAction === 'delete' })) return;
        sync();
        if (submitting || submit.disabled || action.value !== selectedAction || selectedIds !== checks.filter(check => check.checked).map(check => check.value).join(',') || selectedPrice !== price.value || !form.reportValidity()) return;
        submitting = true;
        submit.disabled = true;
        HTMLFormElement.prototype.submit.call(form);
    });
    window.addEventListener('pageshow', () => { submitting = false; sync(); });
    sync();
})();
