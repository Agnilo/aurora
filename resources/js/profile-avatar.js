(() => {
    const input = document.getElementById('pr-avatar-file');
    const preview = document.getElementById('avatarPreview');
    const initial = document.getElementById('avatarInitial');
    if (!input || !preview || !initial) return;
    const originalSource = preview.getAttribute('src');
    let previewUrl = null;

    input.addEventListener('change', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
        previewUrl = null;

        const file = input.files[0];

        if (!file) {
            preview.src = originalSource;
            preview.hidden = !originalSource;
            initial.hidden = Boolean(originalSource);
            return;
        }

        previewUrl = URL.createObjectURL(file);
        preview.src = previewUrl;
        preview.hidden = false;
        initial.hidden = true;
    });

    window.addEventListener('pagehide', () => {
        if (previewUrl) URL.revokeObjectURL(previewUrl);
    }, { once: true });
})();
