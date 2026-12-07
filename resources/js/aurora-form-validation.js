import '../css/components/aurora-field-validation.css';
import '../css/components/aurora-select.css';

(() => {
    const source = document.querySelector('meta[name="aurora-validation"]');
    let catalog = {};
    try { catalog = JSON.parse(source?.content || '{}'); } catch { /* Server messages remain usable. */ }
    const { messages = {}, fields = {} } = catalog || {};
    const marked = new Map();
    const pending = new Map();
    let queued = false;
    let serial = 0;
    const controls = 'input[name], select[name], textarea[name]';
    const nativeErrors = '.auth-error, .gf-error, .pr-error, .invalid-feedback, .text-danger, .text-red-600, .aurora-field-error';

    const nameOf = field => field.name.replace(/\[([^\]]*)\]/g, '.$1').replace(/\.$/, '');
    const usable = field => field && field.matches(controls) && field.type !== 'hidden'
        && !['submit', 'button', 'reset', 'image'].includes(field.type) && !field.disabled;
    const groupField = field => ['checkbox', 'radio'].includes(field.type);
    function labelOf(field) {
        const name = nameOf(field);
        const label = fields[name] || fields[name.split('.').at(-1)];
        if (label) return label;
        const aria = field.getAttribute('aria-label');
        if (aria) return aria;
        const element = field.labels?.[0] || field.closest('label');
        if (element) {
            const clone = element.cloneNode(true);
            clone.querySelectorAll('input, select, textarea, button, svg, [aria-hidden="true"], ' + nativeErrors).forEach(node => node.remove());
            const text = clone.textContent.trim().replace(/\s+/g, ' ');
            if (text) return text;
        }
        return messages.field || '';
    }

    function messageFor(field) {
        const v = field.validity;
        if (v.customError) return field.validationMessage;
        let key = 'invalid';
        if (v.valueMissing) {
            key = field.tagName === 'SELECT' || field.type === 'radio' ? 'select'
                : field.type === 'checkbox' ? 'checkbox' : 'required';
        } else if (v.typeMismatch) {
            key = field.type === 'email' ? 'email' : field.type === 'url' ? 'url' : 'format';
        } else if (v.badInput) {
            key = field.type === 'number' ? 'number' : field.type === 'date' ? 'date' : 'invalid';
        } else if (v.rangeUnderflow) {
            key = field.type === 'date' ? 'minDate' : 'min';
        } else if (v.rangeOverflow) {
            key = field.type === 'date' ? 'maxDate' : 'max';
        } else if (v.tooShort) {
            key = 'tooShort';
        } else if (v.tooLong) {
            key = 'tooLong';
        } else if (v.stepMismatch) {
            key = 'step';
        } else if (v.patternMismatch) {
            key = 'format';
        }
        const values = {
            attribute: labelOf(field), min: v.tooShort ? field.minLength : field.min,
            max: v.tooLong ? field.maxLength : field.max
        };
        return (messages[key] || messages.invalid || field.validationMessage)
            .replace(/:(attribute|min|max)\b/g, (_, name) => String(values[name] ?? ''));
    }

    function displayField(field) {
        // Rich text uses a hidden textarea and an adjacent visible editor.
        if (field.hidden && field.nextElementSibling?.matches('.aurora-rte')) {
            return field.nextElementSibling.querySelector('[contenteditable="true"]') || field;
        }
        return field;
    }
    function groupOf(field) {
        if (!groupField(field) || !field.form) return [field];
        return [...field.form.elements].filter(item => usable(item) && item.name === field.name && item.type === field.type);
    }
    function reveal(field) {
        for (let node = field.closest('details'); node; node = node.parentElement?.closest('details')) node.open = true;
    }
    function anchorOf(field) {
        if (groupField(field)) {
            const last = groupOf(field).at(-1) || field;
            return last.closest('label') || last;
        }
        const visual = displayField(field);
        return visual.closest('.aurora-rte, .pr-input-prefix, .input-group') || visual;
    }
    function existingError(field, anchor) {
        const described = (field.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean);
        for (const id of described) {
            const node = document.getElementById(id);
            if (node && node.id.endsWith('-error') && node.closest('form') === field.form
                && !node.matches('[data-rte-error]')) return node;
        }
        const sibling = anchor.nextElementSibling;
        if (sibling?.matches(nativeErrors)) return sibling;
        // Some labels wrap the control while the existing error is just outside.
        const label = anchor.closest('label');
        if (label?.nextElementSibling?.matches(nativeErrors)) return label.nextElementSibling;
        return null;
    }
    function showField(field, list, server = false) {
        reveal(field);
        const group = groupOf(field);
        const key = group[0] || field;
        let record = marked.get(key);
        if (!record) {
            const anchor = anchorOf(field);
            let box = existingError(field, anchor);
            if (!box) {
                box = document.createElement('div');
                // A span is valid inside a wrapping label and is styled as a block.
                if (anchor.closest('label')) box = document.createElement('span');
                anchor.after(box);
            }
            box.classList.add('aurora-field-error');
            box.id ||= `aurora-field-error-${++serial}`;
            box.setAttribute('aria-live', 'polite');
            record = { box, controls: [...new Set(group.flatMap(item => [item, displayField(item)]))], server };
            marked.set(key, record);
        }
        record.server = server;
        record.box.replaceChildren(...[...new Set(list)].filter(Boolean).map(message => {
            const line = document.createElement('span');
            line.textContent = message;
            return line;
        }));
        record.box.hidden = false;
        for (const control of record.controls) {
            control.setAttribute('aria-invalid', 'true');
            const ids = new Set((control.getAttribute('aria-describedby') || '').split(/\s+/).filter(Boolean));
            ids.add(record.box.id);
            control.setAttribute('aria-describedby', [...ids].join(' '));
        }
    }
    function clearRecord(key, record) {
        record.box.hidden = true;
        record.box.replaceChildren();
        for (const control of record.controls) {
            control.removeAttribute('aria-invalid');
            const ids = (control.getAttribute('aria-describedby') || '').split(/\s+/).filter(id => id && id !== record.box.id);
            if (ids.length) control.setAttribute('aria-describedby', ids.join(' '));
            else control.removeAttribute('aria-describedby');
        }
        marked.delete(key);
    }
    function focusField(field) {
        const visual = displayField(field);
        if (visual.getClientRects().length && !visual.disabled) visual.focus();
    }
    function flush() {
        queued = false;
        for (const [form, invalid] of pending) {
            if (!form.isConnected) continue;
            const active = [...invalid].filter(field => field.isConnected && field.willValidate && !field.validity.valid);
            for (const field of active) showField(field, [messageFor(field)]);
            const first = active.find(field => displayField(field).getClientRects().length);
            if (first) focusField(first);
        }
        pending.clear();
    }
    document.addEventListener('invalid', event => {
        const field = event.target;
        if (!usable(field) || !field.form || field.form.noValidate || !messages.invalid) return;
        // Keep native submission blocking, replace only the browser's tooltip.
        event.preventDefault();
        reveal(field);
        if (!pending.has(field.form)) pending.set(field.form, new Set());
        pending.get(field.form).add(field);
        if (!queued) { queued = true; setTimeout(flush, 0); }
    }, true);

    function edited(event) {
        const target = event.target;
        for (const [key, record] of marked) {
            if (!key.isConnected) { marked.delete(key); continue; }
            if (!record.controls.includes(target) && !record.controls.some(control => control.contains(target))) continue;
            if (record.server || record.controls.filter(control => control.willValidate).every(control => control.validity.valid)) {
                clearRecord(key, record);
            }
        }
    }
    document.addEventListener('input', edited);
    document.addEventListener('change', edited);

    // Laravel redirects with a keyed error bag. Move each message to its field;
    // leave non-field errors in a visible form summary instead of a toast.
    function placeServerErrors() {
        const summary = document.getElementById('aurora-validation-summary');
        if (!summary) return;
        const entries = [...summary.querySelectorAll('[data-validation-key]')];
        const all = [...document.querySelectorAll(controls)].filter(usable);
        const matches = key => {
            const exact = all.filter(field => nameOf(field) === key);
            if (exact.length) return exact;
            // Laravel array validation: weekdays.0 → weekdays[].
            return all.filter(field => field.name.endsWith('[]') && key.replace(/\.\d+$/, '') === nameOf(field));
        };
        const forms = [...new Set(all.map(field => field.form).filter(Boolean))];
        const scores = forms.map(form => ({ form, score: entries.filter(entry => matches(entry.dataset.validationKey).some(field => field.form === form)).length }));
        const highest = Math.max(0, ...scores.map(item => item.score));
        const best = scores.filter(item => item.score === highest && highest > 0);
        const mainForm = best.length === 1 ? best[0].form : null;
        const mapped = new Map();
        for (const entry of entries) {
            let candidates = matches(entry.dataset.validationKey);
            if (mainForm && candidates.some(field => field.form === mainForm)) candidates = candidates.filter(field => field.form === mainForm);
            const candidatesForms = new Set(candidates.map(field => field.form));
            const field = candidates[0];
            if (!field || candidatesForms.size > 1 || (candidates.length > 1 && !candidates.every(item => groupField(item) && item.name === field.name))) continue;
            reveal(field);
            if (!displayField(field).getClientRects().length) continue;
            // The registration form already owns its field errors and AJAX lifecycle.
            if (field.form?.id === 'registration-form') {
                const box = document.getElementById(`${field.name}-error`);
                if (box?.textContent.trim()) { entry.remove(); continue; }
            }
            const target = groupOf(field)[0] || field;
            if (!mapped.has(target)) mapped.set(target, []);
            mapped.get(target).push(entry.textContent.trim());
            entry.remove();
        }
        for (const [field, list] of mapped) showField(field, list, true);
        if (!summary.querySelector('[data-validation-key]')) summary.remove();
        else if (mainForm) mainForm.prepend(summary);
        else {
            const main = document.querySelector('main') || document.querySelector('.auth-form') || document.querySelector('form');
            if (main) main.prepend(summary);
        }
        const first = [...mapped.keys()].find(field => displayField(field).getClientRects().length);
        if (first) focusField(first);
    }
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', placeServerErrors, { once: true });
    else queueMicrotask(placeServerErrors);
})();
