import '../css/components/language-select.css';

document.addEventListener('change', event => {
    const select = event.target;
    if (!(select instanceof HTMLSelectElement) || !select.matches('[data-aurora-language-switch]')) return;
    const url = new URL(select.value, window.location.href);
    if (url.origin === window.location.origin) window.location.assign(url.href);
});

// Restore the displayed language if the browser restores the previous page from cache.
window.addEventListener('pageshow', event => {
    if (!event.persisted) return;
    document.querySelectorAll('select[data-aurora-language-switch]').forEach(select => {
        const original = Array.from(select.options).find(option => option.defaultSelected);
        if (original) select.value = original.value;
    });
});
