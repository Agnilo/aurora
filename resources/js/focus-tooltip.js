document.addEventListener('click', event => {
    const button = event.target instanceof Element ? event.target.closest('[data-focus-cycle-info]') : null;
    if (button) button.focus();
});

document.addEventListener('keydown', event => {
    if (event.key === 'Escape' && event.target instanceof Element && event.target.matches('[data-focus-cycle-info]')) {
        event.target.blur();
    }
});
