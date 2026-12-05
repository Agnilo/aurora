// Only reveal an initial mascot scene once every rendered image is decoded.
function waitForImage(image) {
    if (typeof image.decode === 'function') {
        return image.decode().then(() => {
            if (!image.naturalWidth) throw new Error('Empty mascot image');
        });
    }
    if (image.complete) {
        return image.naturalWidth ? Promise.resolve() : Promise.reject(new Error('Mascot image failed'));
    }
    return new Promise((resolve, reject) => {
        const finish = (ok) => {
            image.removeEventListener('load', onLoad);
            image.removeEventListener('error', onError);
            if (ok) resolve();
            else reject(new Error('Mascot image failed'));
        };
        const onLoad = () => finish(Boolean(image.naturalWidth));
        const onError = () => finish(false);
        image.addEventListener('load', onLoad);
        image.addEventListener('error', onError);
        if (image.complete) finish(Boolean(image.naturalWidth));
    });
}

// Shared by dashboard and the interactive editor; concurrent callers join one initial load.
const sceneLoads = new WeakMap();
export function revealScene(scene) {
    if (!sceneLoads.has(scene)) sceneLoads.set(scene, loadScene(scene));
    return sceneLoads.get(scene);
}

export async function waitForImages(images) {
    let timer;
    try {
        await Promise.race([
            Promise.all(images.map(waitForImage)),
            new Promise((_, reject) => {
                timer = window.setTimeout(() => reject(new Error('Mascot loading timed out')), 15000);
            }),
        ]);
    } finally {
        window.clearTimeout(timer);
    }
}

async function loadScene(scene) {
    const images = [...scene.querySelectorAll('img.dashboard-ui-room-background, img.aurora-mascot-layer')];
    if (!images.length) {
        scene.dataset.mascotScene = 'ready';
        return;
    }
    scene.setAttribute('aria-busy', 'true');
    try {
        await waitForImages(images);
        // A single state change reveals all the decoded layers together.
        scene.dataset.mascotScene = 'ready';
    } catch (_) {
        // Never show a partially assembled character or an endless skeleton.
        scene.dataset.mascotScene = 'error';
    } finally {
        scene.removeAttribute('aria-busy');
    }
}

function initializeMascotScenes() {
    document.documentElement.setAttribute('data-aurora-scene-js', '');
    document.documentElement.setAttribute('data-aurora-scene-initialized', '');
    document.querySelectorAll('[data-mascot-scene="pending"]').forEach(revealScene);
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initializeMascotScenes, { once: true });
} else {
    initializeMascotScenes();
}
