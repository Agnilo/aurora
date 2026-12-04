// Native modal: focus trapping, Escape and focus restoration are browser-managed.
document.addEventListener('click', (event) => {
    if (!(event.target instanceof Element)) return;
    const trigger = event.target.closest('[data-reward-rules-open]');
    if (trigger) {
        const dialog = document.getElementById(trigger.getAttribute('aria-controls'));
        if (dialog instanceof HTMLDialogElement && !dialog.open) dialog.showModal();
        return;
    }
    const dialog = event.target;
    if (!(dialog instanceof HTMLDialogElement) || dialog.id !== 'ap-reward-rules-dialog' || !dialog.open) return;
    const rect = dialog.getBoundingClientRect();
    if (event.clientX < rect.left || event.clientX > rect.right ||
        event.clientY < rect.top || event.clientY > rect.bottom) dialog.close();
});
