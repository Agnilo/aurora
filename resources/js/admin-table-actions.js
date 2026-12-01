function initLanguageTooltips() {
    if (!window.bootstrap?.Tooltip) return;
    document.querySelectorAll('[data-language-delete-info]').forEach(element => {
        window.bootstrap.Tooltip.getOrCreateInstance(element, {
            container: 'body',
            trigger: 'hover focus',
        });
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

document.addEventListener('submit', event => {
    const form = event.target;
    if (!form.matches('form[data-native-confirm]')) return;
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
});

function initAdminTables() {
    initLanguageTooltips();
    initLookupSorting();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAdminTables, { once: true });
else initAdminTables();
