document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.sidebar-toggle[aria-controls]').forEach(toggle => {
        const submenu = document.getElementById(toggle.getAttribute('aria-controls'));
        if (!submenu) return;
        toggle.addEventListener('click', () => {
            const opened = !submenu.classList.contains('open');
            submenu.classList.toggle('open', opened);
            toggle.classList.toggle('active', opened || submenu.querySelector('.active') !== null);
            toggle.setAttribute('aria-expanded', String(opened));
        });
    });
});
