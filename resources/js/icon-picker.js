(() => {
    if (window.auroraIconDropdownBound) return;
    window.auroraIconDropdownBound = true;

    const filter = dropdown => {
        const query = dropdown.querySelector('[data-icon-search]').value.trim().toLowerCase();
        let visible = 0;
        dropdown.querySelectorAll('[data-icon-choice]').forEach(option => {
            const name = option.dataset.iconChoice;
            const match = !query || name.includes(query) || name.replaceAll('-', ' ').includes(query);
            option.hidden = !match;
            if (match) visible++;
        });
        dropdown.querySelector('[data-icon-empty]').hidden = visible !== 0;
    };

    document.addEventListener('click', event => {
        if (!(event.target instanceof Element)) return;
        document.querySelectorAll('[data-icon-dropdown][open]').forEach(dropdown => {
            if (!dropdown.contains(event.target)) dropdown.open = false;
        });

        const option = event.target.closest('[data-icon-choice]');
        if (!option) return;
        const dropdown = option.closest('[data-icon-dropdown]');
        if (!dropdown) return;
        const input = dropdown.querySelector('[data-icon-value]');
        input.value = option.dataset.iconChoice;
        dropdown.querySelector('[data-icon-preview]').replaceChildren(option.querySelector('svg').cloneNode(true));
        dropdown.querySelectorAll('[data-icon-choice]').forEach(item => {
            item.setAttribute('aria-pressed', String(item === option));
        });
        input.dispatchEvent(new Event('change', { bubbles: true }));
        dropdown.querySelector('[data-icon-search]').value = '';
        filter(dropdown);
        dropdown.open = false;
        dropdown.querySelector('summary').focus();
    });

    document.addEventListener('input', event => {
        if (event.target.matches('[data-icon-search]')) {
            filter(event.target.closest('[data-icon-dropdown]'));
        }
    });

    document.addEventListener('keydown', event => {
        const dropdown = event.target.closest('[data-icon-dropdown]');
        if (!dropdown) return;
        if (event.key === 'Escape') {
            dropdown.open = false;
            dropdown.querySelector('summary').focus();
            event.preventDefault();
        }
        if (event.key === 'Enter' && event.target.matches('[data-icon-search]')) {
            event.preventDefault();
        }
    });
})();
