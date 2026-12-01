document.addEventListener('submit', event => {
    const form = event.target;
    if (event.defaultPrevented || !form.matches('form[data-native-confirm]')) return;
    if (!window.confirm(form.dataset.confirm)) event.preventDefault();
});
