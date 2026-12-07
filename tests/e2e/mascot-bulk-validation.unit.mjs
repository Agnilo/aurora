import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import test from 'node:test';
import vm from 'node:vm';

const source = await readFile(new URL('../../resources/js/admin-mascot-items.js', import.meta.url), 'utf8');
function fixture() {
    let invalidCalls = 0;
    const control = (extra = {}) => ({
        value: '', checked: false, disabled: false, hidden: false, required: false,
        dataset: {}, listeners: {}, classList: { toggle() {} }, focus() {},
        addEventListener(name, fn) { this.listeners[name] = fn; },
        get validity() { return { valid: this.disabled || !this.required || this.value !== '' }; },
        checkValidity() { invalidCalls++; return this.validity.valid; },
        ...extra,
    });
    const action = control();
    const price = control();
    const compatibility = control();
    const priceBox = control({ querySelector: () => price });
    const compatibilityBox = control({ querySelector: () => compatibility });
    const submit = control();
    const clear = control();
    const all = control();
    const check = control({ value: '1' });
    const fields = {
        '[data-selected-count]': control(), '[data-bulk-action]': action,
        '[data-bulk-price]': priceBox, '[data-bulk-compatibility]': compatibilityBox,
        '[data-bulk-submit]': submit, '[data-clear-selection]': clear,
        '[data-bulk-blocked]': control(),
    };
    const form = control({ querySelector: key => fields[key] });
    vm.runInNewContext(source, {
        document: { querySelector: key => key === '[data-mascot-bulk]' ? form : all, querySelectorAll: () => [check] },
        window: { addEventListener() {} },
    });
    check.checked = true;
    check.listeners.change();
    return { action, price, compatibility, submit, clear, calls: () => invalidCalls };
}

test('bulk compatibility and price wait for input without firing invalid events', () => {
    const f = fixture();
    f.action.value = 'compatibility';
    f.action.listeners.change();
    assert.equal(f.compatibility.required, true);
    assert.equal(f.submit.disabled, true);
    assert.equal(f.calls(), 0);
    f.compatibility.value = 'mixed';
    f.compatibility.listeners.change();
    assert.equal(f.submit.disabled, false);
    f.action.value = 'price';
    f.action.listeners.change();
    assert.equal(f.compatibility.disabled, true);
    assert.equal(f.price.required, true);
    assert.equal(f.submit.disabled, true);
    f.price.value = '0';
    f.price.listeners.input();
    assert.equal(f.submit.disabled, false);
    assert.equal(f.calls(), 0);
    f.clear.listeners.click();
    assert.equal(f.submit.disabled, true);
});
