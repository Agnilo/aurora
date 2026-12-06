function initBadgeCategory() {
    const select = document.getElementById('badge-category');
    if (!select) return;
    const fields = document.querySelectorAll('.condition-field');
    function sync() {
        const key = select.selectedOptions[0]?.dataset.key;
        fields.forEach(field => {
            const active = field.dataset.category === key;
            field.classList.toggle('d-none', !active);
            field.querySelectorAll('input, select').forEach(input => { input.disabled = !active; input.required = active; });
        });
    }
    select.addEventListener('change', sync);
    sync();
}

function initLookupColor() {
    const picker = document.getElementById('colorPicker');
    const input = document.getElementById('colorHex');
    if (!picker || !input) return;
    picker.addEventListener('input', e => { input.value = e.target.value.toLowerCase(); });
    input.addEventListener('input', e => { const hex = e.target.value.trim(); if (/^#([0-9a-f]{3}|[0-9a-f]{6})$/i.test(hex)) picker.value = hex; });
}

function initAdminFields() {
    initBadgeCategory();
    initLookupColor();
}

if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', initAdminFields, { once: true });
else initAdminFields();
