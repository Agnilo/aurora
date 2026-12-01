(() => {
    const select = document.getElementById('admin-active-assessment');
    if (!select) return;
    select.addEventListener('change', () => {
        const url = new URL(window.location.href);
        url.searchParams.set('assessment', select.value);
        url.hash = 'admin-preferences-title';
        window.location.assign(url);
    });
    const mode = document.getElementById('admin-priority-mode');
    const areas = document.getElementById('admin-priority-areas');
    if (!mode || !areas) return;
    mode.addEventListener('change', () => {
        areas.hidden = areas.disabled = mode.value !== 'custom';
    });
})();
