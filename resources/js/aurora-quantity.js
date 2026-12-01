(() => {
    const pending = new Set();
    function syncFields(section) {
        const select = section.querySelector('[data-quantity-mode]');
        const fields = section.querySelector('[data-quantity-settings]');
        if (!select || !fields) return;
        const enabled = select.value === 'quantity';
        fields.hidden = !enabled;
        fields.querySelectorAll('input').forEach(input => {
            input.disabled = !enabled || select.disabled;
            input.required = enabled && !select.disabled;
        });
        const target = fields.querySelector('[name=quantity_target]');
        const step = fields.querySelector('[name=quantity_step]');
        if (target && step) step.max = target.value || '1000000';
    }
    const init = () => document.querySelectorAll('[data-quantity-fields]').forEach(syncFields);
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init); else init();
    document.addEventListener('change', e => { const section = e.target.closest('[data-quantity-fields]'); if (section) syncFields(section); });
    document.addEventListener('input', e => { if (e.target.matches('[name=quantity_target]')) syncFields(e.target.closest('[data-quantity-fields]')); });
    document.addEventListener('submit', async e => {
        const form = e.target;
        if (!form.matches('[data-quantity-adjust]')) return;
        e.preventDefault();
        const group = form.closest('[data-quantity-control]');
        const key = group.dataset.key;
        if (pending.has(key)) return;
        const button = e.submitter || form.querySelector('button');
        const data = new FormData(form);
        data.set('direction', button.value);
        const groups = () => [...document.querySelectorAll('[data-quantity-control]')].filter(el => el.dataset.key === key);
        pending.add(key);
        groups().forEach(el => { el.dataset.busy = '1'; el.querySelectorAll('button').forEach(b => b.disabled = true); });
        let progress = Number(group.querySelector('[data-quantity-value]').textContent);
        let reloading = false;
        try {
            const response = await fetch(form.action, { method: 'POST', credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, body: data });
            if (!response.ok) throw new Error(String(response.status));
            const result = await response.json();
            if (result.success !== true || !Number.isInteger(result.quantity_progress)) throw new Error('Invalid response');
            progress = result.quantity_progress;
            if (result.reload) { reloading = true; window.location.reload(); return; }
            document.dispatchEvent(new CustomEvent('aurora:quantity-updated', { detail: { key, progress } }));
        } catch (error) {
            document.dispatchEvent(new CustomEvent('aurora:toast', { detail: { type: 'error', message: group.dataset.error } }));
        } finally {
            if (!reloading) {
                pending.delete(key);
                groups().forEach(el => {
                    delete el.dataset.busy;
                    const max = Number(el.dataset.target);
                    el.querySelector('[data-quantity-value]').textContent = progress;
                    const meter = el.querySelector('.aq-meter');
                    meter.setAttribute('aria-valuenow', String(progress));
                    meter.firstElementChild.style.width = `${Math.min(100, progress / max * 100)}%`;
                    el.querySelectorAll('button').forEach(b => b.disabled = el.dataset.available !== '1' || (b.value === 'decrease' ? progress <= 0 : progress >= max));
                });
            }
        }
    });
})();
