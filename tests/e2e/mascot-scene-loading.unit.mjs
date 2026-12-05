import { test } from 'node:test';
import assert from 'node:assert/strict';

globalThis.document = { readyState: 'loading', addEventListener() {} };
globalThis.window = {
    setTimeout() { throw new Error('Image readiness must not use a fixed timeout'); },
    clearTimeout() {},
};
const { revealScene, waitForImages } = await import('../../resources/js/mascot-scene-loading.js');
const deferred = () => {
    let resolve, reject;
    const promise = new Promise((yes, no) => { resolve = yes; reject = no; });
    return { promise, resolve, reject };
};
const sceneFor = images => ({
    dataset: { mascotScene: 'pending' },
    attrs: new Map(),
    querySelectorAll: () => images,
    setAttribute(name, value) { this.attrs.set(name, value); },
    removeAttribute(name) { this.attrs.delete(name); },
});
test('scene waits for every image and shares the same initial load', async () => {
    const slow = deferred();
    const image = { naturalWidth: 0, decode: () => slow.promise };
    const scene = sceneFor([{ naturalWidth: 1254, decode: async () => {} }, image]);
    const pending = revealScene(scene);
    assert.equal(revealScene(scene), pending);
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(scene.dataset.mascotScene, 'pending');
    assert.equal(scene.attrs.get('aria-busy'), 'true');
    image.naturalWidth = 1254;
    slow.resolve();
    await pending;
    assert.equal(scene.dataset.mascotScene, 'ready');
    assert.equal(scene.attrs.has('aria-busy'), false);
});
test('actual decode errors still display error state', async () => {
    const bad = { naturalWidth: 0, decode: async () => { throw new Error('Broken PNG'); } };
    await assert.rejects(waitForImages([bad]), /Broken PNG/);
    const scene = sceneFor([bad]);
    await revealScene(scene);
    assert.equal(scene.dataset.mascotScene, 'error');
    assert.equal(scene.attrs.has('aria-busy'), false);
});
test('empty decoded image is rejected', async () => {
    await assert.rejects(waitForImages([{ naturalWidth: 0, decode: async () => {} }]), /Empty mascot image/);
});
