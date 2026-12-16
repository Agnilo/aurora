function initDeleteTooltips() {
    if (!window.bootstrap?.Tooltip) return;
    document.querySelectorAll('[data-language-delete-info], [data-badge-delete-info], [data-mascot-delete-info], [data-level-delete-info], [data-admin-stats-info], [data-admin-translation-import-info]').forEach(element => {
        const tooltip = window.bootstrap.Tooltip.getOrCreateInstance(element, {
            container: 'body',
            trigger: 'hover focus',
        });
        if (element.hasAttribute('data-admin-stats-info')) {
            element.addEventListener('keydown', event => {
                if (event.key === 'Escape') tooltip.hide();
            });
        }
    });
}

function initLookupSorting() {
    if (!window.Sortable) return;
    document.querySelectorAll('[data-lookup-sortable]').forEach(block => {
        new window.Sortable(block, {
            animation: 150,
            handle: '.drag-handle',
            onEnd: () => {
                const order = Array.from(block.querySelectorAll('tr')).map((row, index) => ({ id: row.dataset.id, order: index + 1 }));
                fetch(block.dataset.reorderUrl, {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': block.dataset.csrf },
                    body: JSON.stringify({ order }),
                });
            },
        });
    });
}

document.addEventListener('change', event => {
    const field = event.target;
    if (field.matches('select[data-admin-auto-submit]')) field.form?.requestSubmit();
    if (field.matches('input[type="file"][data-admin-upload-submit]') && field.files.length) {
        if (field.form) HTMLFormElement.prototype.submit.call(field.form);
    }
});

function initAdminTables() {
    initDeleteTooltips();
    initLookupSorting();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAdminTables, { once: true });
else initAdminTables();
