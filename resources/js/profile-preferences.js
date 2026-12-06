export function initProfilePreferences(doc = document) {
    for (const form of doc.querySelectorAll('[data-profile-preferences]')) {
        const mode = form.querySelector('[data-preference-category-mode]');
        const categories = form.querySelector('[data-preference-categories]');
        if (!mode || !categories) continue;
        const sync = () => {
            const custom = mode.value === 'custom';
            categories.hidden = !custom;
            categories.disabled = !custom;
        };
        mode.addEventListener('change', sync);
        sync();
    }
}

if (typeof document !== 'undefined') initProfilePreferences();
