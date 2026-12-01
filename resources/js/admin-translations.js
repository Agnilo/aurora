(() => {
    const form = document.getElementById('translation-bulk-form');
    if (!form) return;
    const all = document.getElementById('translation-select-all');
    const rows = [...document.querySelectorAll('[data-translation-select]')];
    const actions = document.getElementById('translation-bulk-actions');
    const countLabel = document.getElementById('translation-bulk-count');
    const button = actions.querySelector('button');
    const sync = () => {
        const count = rows.filter(row => row.checked).length;
        all.checked = count === rows.length && count > 0;
        all.indeterminate = count > 0 && count < rows.length;
        actions.hidden = count === 0;
        button.disabled = count === 0;
        countLabel.textContent = form.dataset.countLabel.replace(':count', String(count));
        return count;
    };
    all.addEventListener('change', () => {
        rows.forEach(row => row.checked = all.checked);
        sync();
    });
    rows.forEach(row => row.addEventListener('change', sync));
    let submitting = false;
    form.addEventListener('submit', async event => {
        event.preventDefault();
        const count = sync();
        if (!count || submitting) return;
        const selected = rows.filter(row => row.checked).map(row => row.value);
        if (!await window.auroraAdminConfirm(form.dataset.confirm.replace(':count', String(count)), { danger: true })) return;
        if (submitting) return;
        submitting = true;
        form.elements.selected_json.value = JSON.stringify(selected);
        button.disabled = true;
        HTMLFormElement.prototype.submit.call(form);
    });
    window.addEventListener('pageshow', () => { submitting = false; sync(); });
    sync();
})();
