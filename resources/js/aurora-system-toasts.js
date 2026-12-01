const allowedTypes = new Set(['success', 'error', 'warning', 'info', 'completion']);
const storageKey = 'aurora.system-toast.reload.v1';
const timers = new WeakMap();
const root = document.getElementById('aurora-system-toasts');
const mode = () => document.body?.dataset.gamification || 'hidden';
const allowsCompletion = () => ['subtle', 'prominent'].includes(mode());
const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;
const completionKinds = new Set(['activity', 'confirmation', 'xp', 'coins', 'level', 'badge', 'goal', 'milestone']);
const achievementKinds = new Set(['level', 'badge', 'goal', 'milestone']);
const normalize = value => [...new Set((Array.isArray(value) ? value : [value])
    .filter(message => typeof message === 'string').map(message => message.trim()).filter(Boolean))];
const safeImage = value => {
    if (typeof value !== 'string' || !value) return '';
    try {
        const url = new URL(value, location.href);
        return ['http:', 'https:'].includes(url.protocol) && url.origin === location.origin ? url.href : '';
    } catch { return ''; }
};
const normalizeCompletion = value => (Array.isArray(value) ? value : [value]).flatMap(item => {
    if (typeof item === 'string') {
        const message = item.trim();
        return message ? [{ kind: 'activity', message, title: message, detail: '', amount: '', image: '', description: '' }] : [];
    }
    if (!item || !completionKinds.has(item.kind) || typeof item.message !== 'string' || !item.message.trim()) return [];
    const clean = key => typeof item[key] === 'string' ? item[key].trim() : '';
    return [{ kind: item.kind, message: clean('message'), title: clean('title') || clean('message'), detail: clean('detail'), amount: clean('amount'), image: safeImage(item.image), description: clean('description') }];
});
const visibleCompletion = value => {
    const items = normalizeCompletion(value);
    return allowsCompletion() ? items : items.filter(item => item.kind === 'confirmation');
};
const defaultDuration = type => ['error', 'warning'].includes(type) ? 8000 : 5000;

function icon(type, kind) {
    const name = kind || (['success', 'completion'].includes(type) ? 'confirmation' : ['error', 'warning'].includes(type) ? 'error' : 'info');
    return document.getElementById(`aurora-toast-icon-${name}`)?.content.cloneNode(true) || document.createDocumentFragment();
}

function signature(type, messages) { return `${type}:${normalize(messages).join('\n')}`; }

function dismiss(toast) {
    const state = timers.get(toast);
    if (state) clearTimeout(state.timer);
    timers.delete(toast);
    toast.remove();
}

function activate(toast) {
    if (timers.has(toast)) return;
    const type = toast.dataset.toastType;
    if (type === 'completion' && !allowsCompletion()) { toast.remove(); return; }
    const duration = Number(toast.dataset.toastDuration);
    const messages = [...toast.querySelectorAll('.aurora-system-toast__message li, .aurora-system-toast__message > span')].map(node => node.textContent);
    toast.dataset.toastSignature = signature(type, messages);
    const state = { remaining: Number.isFinite(duration) && duration >= 0 ? duration : defaultDuration(type), timer: null, started: 0, pointer: false, focus: false };
    timers.set(toast, state);
    const pause = () => {
        if (state.timer === null) return;
        clearTimeout(state.timer);
        state.timer = null;
        state.remaining = Math.max(0, state.remaining - (performance.now() - state.started));
    };
    const resume = () => {
        if (state.pointer || state.focus || state.timer !== null || duration === 0) return;
        if (state.remaining <= 0) { dismiss(toast); return; }
        state.started = performance.now();
        state.timer = window.setTimeout(() => dismiss(toast), state.remaining);
    };
    toast.addEventListener('pointerenter', () => { state.pointer = true; pause(); });
    toast.addEventListener('pointerleave', () => { state.pointer = false; resume(); });
    toast.addEventListener('focusin', () => { state.focus = true; pause(); });
    toast.addEventListener('focusout', event => { if (!toast.contains(event.relatedTarget)) { state.focus = false; resume(); } });
    toast.querySelector('[data-toast-close]')?.addEventListener('click', () => dismiss(toast));
    resume();
}

function textElement(tag, className, value) {
    const element = document.createElement(tag);
    element.className = className;
    element.textContent = value;
    return element;
}

function countAmount(node, amount) {
    if (mode() !== 'prominent' || reducedMotion()) return;
    const match = /^\+(\d+)(.*)$/.exec(amount);
    if (!match) return;
    const total = Number(match[1]);
    if (!Number.isSafeInteger(total) || total < 1) return;
    const start = performance.now();
    const duration = 500;
    node.textContent = `+0${match[2]}`;
    const tick = time => {
        if (!node.isConnected) return;
        const ratio = Math.min(1, (time - start) / duration);
        const value = Math.round(total * (1 - (1 - ratio) ** 3));
        node.textContent = `+${value}${match[2]}`;
        if (ratio < 1) requestAnimationFrame(tick);
    };
    requestAnimationFrame(tick);
}

function renderToast(messages, type, options = {}, item = null) {
    const key = signature(type, messages);
    const existing = [...root.children].find(node => node.dataset.toastSignature === key);
    if (existing && type !== 'completion') return existing;
    const toast = document.createElement('div');
    toast.className = `aurora-system-toast aurora-system-toast--${type}`;
    toast.dataset.toastType = type;
    if (item) toast.dataset.toastKind = item.kind;
    toast.dataset.toastDuration = String(options.duration === 0 ? 0 : Number.isFinite(options.duration) && options.duration > 0 ? options.duration : defaultDuration(type));
    const symbol = document.createElement('span');
    symbol.className = 'aurora-system-toast__icon';
    symbol.setAttribute('aria-hidden', 'true');
    symbol.append(icon(type, item?.kind));
    const content = document.createElement('div');
    content.className = 'aurora-system-toast__message';
    content.setAttribute('role', ['error', 'warning'].includes(type) ? 'alert' : 'status');
    content.setAttribute('aria-atomic', 'true');
    const close = document.createElement('button');
    close.type = 'button';
    close.className = 'aurora-system-toast__close';
    close.dataset.toastClose = '';
    close.setAttribute('aria-label', root.dataset.closeLabel);
    close.title = root.dataset.closeLabel;
    close.append(icon('info', 'close'));
    toast.append(symbol, content);
    let amountNode;
    if (item) {
        content.append(textElement('span', 'aurora-system-toast__title', item.title));
        if (item.detail) content.append(textElement('span', 'aurora-system-toast__detail', item.detail));
        if (item.amount) {
            amountNode = textElement('strong', 'aurora-system-toast__amount', item.amount);
            amountNode.setAttribute('aria-hidden', 'true');
            content.append(textElement('span', 'aurora-system-toast__sr-only', item.amount));
            toast.append(amountNode);
        }
    } else if (messages.length > 1) {
        const list = document.createElement('ul');
        for (const value of messages) list.append(textElement('li', '', value));
        content.append(list);
    } else content.append(textElement('span', '', messages[0]));
    toast.append(close);
    root.append(toast);
    activate(toast);
    if (amountNode) countAmount(amountNode, item.amount);
    return toast;
}

let activeDialog = null;
const achievementQueue = [];
let dialogId = 0;

function achievementCard(item) {
    const card = document.createElement('section');
    card.className = 'aurora-celebration-card';
    card.dataset.kind = item.kind;
    const art = document.createElement('div');
    art.className = 'aurora-celebration-art';
    art.setAttribute('aria-hidden', 'true');
    if (item.kind === 'badge' && item.image) {
        const image = document.createElement('img');
        image.src = item.image;
        image.alt = '';
        image.addEventListener('error', () => art.replaceChildren(icon('completion', 'badge')), { once: true });
        art.append(image);
    } else {
        art.append(icon('completion', item.kind));
        if (item.kind === 'level' && item.amount) art.append(textElement('strong', 'aurora-celebration-level', item.amount));
    }
    card.append(art, textElement('h3', '', item.title));
    if (item.detail) card.append(textElement('p', 'aurora-celebration-detail', item.detail));
    if (item.description) card.append(textElement('p', 'aurora-celebration-description', item.description));
    return card;
}

function openNextCelebration() {
    if (activeDialog || !achievementQueue.length) return;
    const items = achievementQueue.shift();
    if (mode() !== 'prominent' || typeof HTMLDialogElement === 'undefined' || typeof HTMLDialogElement.prototype.showModal !== 'function') {
        items.forEach(item => renderToast([item.message], 'completion', { duration: 8000 }, item));
        openNextCelebration();
        return;
    }
    const dialog = document.createElement('dialog');
    dialog.className = 'aurora-celebration-dialog';
    const labelId = `aurora-celebration-title-${++dialogId}`;
    dialog.setAttribute('aria-labelledby', labelId);
    const inner = document.createElement('div');
    inner.className = 'aurora-celebration-inner';
    const title = textElement('h2', 'aurora-celebration-heading', items[0].title);
    title.id = labelId;
    // The accessible dialog name comes from the actual achievement; the visible cards carry their own titles.
    title.classList.add('aurora-system-toast__sr-only');
    inner.append(title);
    const list = document.createElement('div');
    list.className = 'aurora-celebration-list';
    items.forEach(item => list.append(achievementCard(item)));
    inner.append(list);
    const close = textElement('button', 'aurora-celebration-close', root.dataset.closeLabel || '×');
    close.type = 'button';
    close.autofocus = true;
    close.addEventListener('click', () => dialog.close());
    inner.append(close);
    dialog.append(inner);
    const previousFocus = document.activeElement;
    dialog.addEventListener('close', () => {
        activeDialog = null;
        dialog.remove();
        if (previousFocus instanceof HTMLElement && previousFocus.isConnected) previousFocus.focus({ preventScroll: true });
        openNextCelebration();
    }, { once: true });
    document.body.append(dialog);
    activeDialog = dialog;
    try { dialog.showModal(); }
    catch {
        activeDialog = null;
        dialog.remove();
        items.forEach(item => renderToast([item.message], 'completion', { duration: 8000 }, item));
        openNextCelebration();
    }
}

function reactOnDashboard(items) {
    if (mode() !== 'prominent' || reducedMotion()) return;
    const mascot = document.querySelector('.dashboard-ui-companion .aurora-mascot-stack');
    mascot?.animate?.([{ translate: '0 0' }, { translate: '0 -9px', offset: .42 }, { translate: '0 0' }], { duration: 580, easing: 'ease-in-out' });
    if (items.some(item => item.kind === 'coins')) {
        document.querySelector('.dashboard-ui-coins strong')?.animate?.([{ scale: '1' }, { scale: '1.18' }, { scale: '1' }], { duration: 520, easing: 'ease-in-out' });
    }
    if (items.some(item => item.kind === 'xp')) {
        document.querySelector('.dashboard-ui-companion-stat progress.dashboard-ui-meter, .dashboard-ui-companion-stat .dashboard-ui-meter > span')?.animate?.([{ opacity: .35 }, { opacity: 1 }], { duration: 550, easing: 'ease-out' });
    }
}

function show(message, type = 'info', options = {}) {
    if (!root || !allowedTypes.has(type)) return null;
    if (type !== 'completion') {
        const messages = normalize(message);
        return messages.length ? renderToast(messages, type, options) : null;
    }
    const items = visibleCompletion(message);
    if (!items.length) return null;
    const confirmations = items.filter(item => item.kind === 'confirmation');
    if (!allowsCompletion()) return confirmations.length ? renderToast(confirmations.map(item => item.message), 'success', options) : null;
    if (mode() === 'subtle') {
        const main = items.find(item => item.kind === 'activity' || item.kind === 'confirmation') || items[0];
        const parts = [main.detail, ...items.filter(item => item !== main).map(item => item.kind === 'xp' || item.kind === 'coins' ? item.message : [item.title, item.detail].filter(Boolean).join(' – '))].filter(Boolean);
        const summary = { ...main, kind: 'activity', amount: '', detail: [...new Set(parts)].join(' | ') };
        return renderToast([main.message], type, options, summary);
    }
    const achievements = items.filter(item => achievementKinds.has(item.kind));
    const ordinary = items.filter(item => !achievementKinds.has(item.kind));
    const rank = { coins: 0, xp: 1, activity: 2, confirmation: 3 };
    ordinary.sort((a, b) => rank[a.kind] - rank[b.kind]);
    const toasts = ordinary.map(item => renderToast([item.message], item.kind === 'confirmation' ? 'success' : type, options, item));
    reactOnDashboard(items);
    if (achievements.length) {
        achievementQueue.push(achievements);
        openNextCelebration();
    }
    return toasts.at(-1) ?? null;
}

function persistForReload(message, type = 'info') {
    const messages = type === 'completion' ? visibleCompletion(message) : normalize(message);
    if (!messages.length || !allowedTypes.has(type)) return false;
    try {
        sessionStorage.setItem(storageKey, JSON.stringify({ messages, type, path: location.pathname, time: Date.now() }));
        return true;
    } catch { return false; }
}

function consumeReload(sessionNotices) {
    try {
        const raw = sessionStorage.getItem(storageKey);
        if (!raw) return;
        sessionStorage.removeItem(storageKey);
        const pending = JSON.parse(raw);
        if (pending.path === location.pathname && Date.now() - pending.time < 30000 && Date.now() >= pending.time) {
            if (pending.type === 'completion' && JSON.stringify(visibleCompletion(pending.messages)) === JSON.stringify(visibleCompletion(sessionNotices))) return;
            show(pending.messages, pending.type);
        }
    } catch { }
}

if (root) {
    [...root.children].forEach(activate);
    window.AuroraToast = Object.freeze({ show, persistForReload });
    document.addEventListener('aurora:toast', event => {
        const { type = 'info', message, duration } = event.detail || {};
        show(message, type, { duration });
    });
    document.addEventListener('aurora:completion', event => show(event.detail, 'completion'));
    document.addEventListener('aurora:quantity-updated', event => {
        if (mode() !== 'prominent' || reducedMotion()) return;
        const key = event.detail?.key;
        if (!key) return;
        document.querySelectorAll('[data-quantity-control]').forEach(control => {
            if (control.dataset.key === key) control.querySelector('.aq-count')?.animate?.([{ opacity: .45 }, { opacity: 1 }], { duration: 300 });
        });
    });
    let notices = [];
    try {
        notices = JSON.parse(root.dataset.completionNotices || '[]');
        show(notices, 'completion');
    } catch { }
    consumeReload(notices);
}
