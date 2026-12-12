(() => {
    const root = document.querySelector('[data-mascot-admin]');
    if (!root) return;
    let catalog = JSON.parse(root.dataset.catalog);
    const current = JSON.parse(root.dataset.current);
    const fixed = JSON.parse(root.dataset.fixed);
    let defaults = JSON.parse(root.dataset.defaults);
    const simulatorCharacters = JSON.parse(root.dataset.simulatorCharacters);
    const characterInputs = [...root.querySelectorAll('[data-simulate-character]')];
    const originalSlot = root.dataset.originalSlot;
    const slot = root.querySelector('#mascot-slot');
    const useUpload = root.querySelector('[data-use-upload]');
    const submit = root.querySelector('[data-mascot-submit]');
    const uploads = [...root.querySelectorAll('[data-upload-layer]')];
    const uploadErrors = new Map(uploads.map(input => [
        input.name, root.querySelector(`#${input.id}-error`),
    ]));
    const serverErrors = new Map(uploads.map(input => [
        input.name, uploadErrors.get(input.name)?.textContent.trim() || '',
    ]));
    const selects = [...root.querySelectorAll('[data-simulate]')];
    const mode = root.querySelector('[data-simulate-mode]');
    const hairPreview = root.querySelector('[data-hair-preview-color]');
    const currentHairColors = JSON.parse(root.dataset.currentHairColors);
    const hairColorLabels = JSON.parse(root.dataset.hairColorLabels);
    const urls = new Map();
    const pending = new Map();
    const invalid = new Set();
    const revisions = new Map();
    const show = () => {
        const layers = characterInputs.length ? {} : { ...fixed };
        const base = root.querySelector('#hair-base-color').value;
        const previewColors = {};
        if (slot.value === 'hair') {
            for (const key of Object.keys(hairColorLabels)) {
                if (key === base) continue;
                const back = urls.get(`hair-color-${key}-back`);
                const front = urls.get(`hair-color-${key}-front`);
                if (back && front) previewColors[key] = { 'hair-back': back, 'hair-front': front };
                else if (currentHairColors[key]) previewColors[key] = currentHairColors[key];
            }
        }
        const preferred = hairPreview.value;
        hairPreview.replaceChildren(new Option(hairColorLabels[base], base));
        for (const key of Object.keys(previewColors)) hairPreview.add(new Option(hairColorLabels[key], key));
        hairPreview.value = Object.hasOwn(previewColors, preferred) ? preferred : base;
        const hasUpload = uploads.some(input => !input.disabled && urls.has(input.name));
        const editing = useUpload.checked && (hasUpload || (slot.value === originalSlot && Object.keys(current).length));
        const effectiveMode = editing && slot.value === 'outfit' ? 'full' : editing && ['top', 'bottom'].includes(slot.value) ? 'separate' : mode.value === 'full' && Object.keys(catalog.outfit || {}).length ? 'full' : 'separate';
        mode.value = effectiveMode;
        for (const group of root.querySelectorAll('[data-simulate-group]')) {
            const type = group.dataset.simulateGroup;
            group.hidden = type === 'outfit' ? effectiveMode !== 'full' : ['top', 'bottom'].includes(type) && effectiveMode === 'full';
        }
        for (const select of selects) Object.assign(layers, catalog[select.dataset.simulate]?.[select.value]?.layers || {});
        if (useUpload.checked) {
            if (slot.value === originalSlot) Object.assign(layers, current);
            for (const input of uploads) if (!input.disabled && urls.has(input.name) && !input.name.startsWith('hair-color-')) layers[input.name] = urls.get(input.name);
            if (slot.value === 'hair' && previewColors[hairPreview.value]) Object.assign(layers, previewColors[hairPreview.value]);
        }
        if (effectiveMode === 'full') { delete layers.top; delete layers.bottom; } else { delete layers.outfit; }
        for (const img of root.querySelectorAll('[data-preview-layer]')) {
            const url = layers[img.dataset.previewLayer];
            img.hidden = !url;
            if (url && img.getAttribute('src') !== url) img.src = url;
        }
        for (const input of uploads) {
            const message = input.disabled ? '' : invalid.has(input.name)
                ? root.dataset.error : (serverErrors.get(input.name) || '');
            const fieldError = uploadErrors.get(input.name);
            input.classList.toggle('is-invalid', Boolean(message));
            input.setAttribute('aria-invalid', message ? 'true' : 'false');
            if (fieldError) {
                if (fieldError.textContent !== message) fieldError.textContent = message;
                fieldError.hidden = !message;
            }
        }
        const activeInvalid = uploads.some(input => !input.disabled && invalid.has(input.name));
        const activePending = uploads.some(input => !input.disabled && pending.has(input.name));
        submit.disabled = activeInvalid || activePending;
    };
    const baseColor = root.querySelector('#hair-base-color');
    const variants = root.querySelector('[data-hair-variants]');
    const syncHairFields = () => {
        variants.hidden = slot.value !== 'hair';
        baseColor.disabled = variants.hidden;
        for (const group of variants.querySelectorAll('[data-hair-variant]')) {
            group.hidden = variants.hidden || group.dataset.hairVariant === baseColor.value;
            for (const input of group.querySelectorAll('input')) input.disabled = group.hidden;
        }
    };
    baseColor.addEventListener('change', () => { syncHairFields(); show(); });
    hairPreview.addEventListener('change', () => { useUpload.checked = true; show(); });
    const syncSlot = () => {
        syncHairFields();
        const price = root.querySelector('#mascot-price');
        price.readOnly = price.dataset.priceDefault === 'true' || slot.value === 'body';
        if (slot.value === 'body') price.value = '0';
        for (const group of root.querySelectorAll('[data-upload-slot]')) {
            group.hidden = group.dataset.uploadSlot !== slot.value;
            group.querySelector('input').disabled = group.hidden || root.dataset.noneLocked === 'true';
        }
        show();
    };
    for (const input of uploads) input.addEventListener('change', () => {
        const name = input.name;
        const revision = (revisions.get(name) || 0) + 1;
        revisions.set(name, revision);
        if (urls.has(name)) URL.revokeObjectURL(urls.get(name));
        urls.delete(name);
        invalid.delete(name);
        pending.delete(name);
        serverErrors.delete(name);
        const file = input.files[0];
        if (!file) { show(); return; }
        if (file.type !== 'image/png' || file.size > 5 * 1024 * 1024) { invalid.add(name); show(); return; }
        const url = URL.createObjectURL(file);
        const image = new Image();
        pending.set(name, revision);
        const finish = valid => {
            if (revisions.get(name) !== revision) { URL.revokeObjectURL(url); return; }
            pending.delete(name);
            if (valid) { urls.set(name, url); useUpload.checked = true; }
            else { URL.revokeObjectURL(url); invalid.add(name); }
            show();
        };
        image.onload = () => finish(image.naturalWidth === 1254 && image.naturalHeight === 1254);
        image.onerror = () => finish(false);
        image.src = url;
        show();
    });
    for (const select of selects) select.addEventListener('change', show);
    mode.addEventListener('change', () => { useUpload.checked = false; show(); });
    useUpload.addEventListener('change', show);
    slot.addEventListener('change', syncSlot);
    const applySimulatorCharacter = () => {
        const character = characterInputs.find(input => input.checked)?.value || 'female';
        const preset = simulatorCharacters[character];
        if (!preset) return;
        catalog = preset.catalog;
        defaults = preset.defaults;
        for (const select of selects) {
            const type = select.dataset.simulate;
            const options = catalog[type] || {};
            select.replaceChildren();
            for (const [key, option] of Object.entries(options)) {
                select.add(new Option(option.label, key));
            }
            select.disabled = select.options.length === 0;
            if (Object.hasOwn(options, defaults[type] ?? '')) select.value = defaults[type];
        }
        const full = [...mode.options].find(option => option.value === 'full');
        if (full) full.disabled = !Object.keys(catalog.outfit || {}).length;
        mode.value = 'separate';
    };
    for (const input of characterInputs) input.addEventListener('change', () => {
        applySimulatorCharacter();
        show();
    });
    root.querySelector('[data-preview-reset]').addEventListener('click', () => {
        applySimulatorCharacter();
        useUpload.checked = false;
        show();
    });
    window.addEventListener('pagehide', () => { for (const url of urls.values()) URL.revokeObjectURL(url); });
    applySimulatorCharacter();
    syncSlot();
})();
