import { test, expect } from '@playwright/test';
import fs from 'node:fs';
const fx = JSON.parse(fs.readFileSync(process.env.AURORA_E2E_FIXTURES, 'utf8'));
const lang = 'lt';
const route = p => `/${lang}/${p}`;
const toast = (page, kind) => page.locator(`#aurora-system-toasts [data-toast-kind="${kind}"]`);
const taskList = 'plans?tab=tasks&status=all';
const habitList = 'plans?tab=habits&status=active';

// Collect browser errors in addition to the scenario's own assertions.
const checked = test.extend({
    browserHealth: [async ({ page }, use) => {
        const errors = [];
        page.on('pageerror', e => errors.push(`JavaScript: ${e.message}`));
        page.on('response', r => {
            if (r.url().startsWith(process.env.AURORA_E2E_URL + '/') && r.status() >= 500) errors.push(`HTTP ${r.status()}: ${r.url()}`);
        });
        await use();
        expect(errors, 'Browser/server errors during scenario').toEqual([]);
    }, { auto: true }]
});

async function goto(page, path) {
    const response = await page.goto(route(path), { waitUntil: 'domcontentloaded' });
    expect(response?.status(), path).toBe(200);
    await page.waitForFunction(() => !!window.AuroraToast);
}
async function login(page, account = 'subtle', locale = 'lt') {
    await page.goto(`/${locale}/login`);
    await page.locator('#email').fill(fx.accounts[account]);
    await page.locator('#password').fill(fx.password);
    await Promise.all([
        page.waitForURL(new RegExp(`/${locale}/(?:dashboard|onboarding|pradzia|susipazinkime)(?:[?#]|$)`)),
        page.locator('form.auth-form button[type=submit]').click()
    ]);
    await page.waitForFunction(() => !!window.AuroraToast);
}
async function submit(page, button) {
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), button.click()]);
    await page.waitForFunction(() => !!window.AuroraToast);
}
// Capture the real server reply before releasing it to the browser. The app
// reloads immediately after reading JSON, so page.waitForResponse().json()
// can lose the response body during navigation.
async function submitReward(page, button, label) {
    const action = await button.locator('xpath=ancestor::form[1]').evaluate(form => form.action);
    const replies = [];
    const capture = async route => {
        const request = route.request();
        if (request.method() !== 'POST' || request.headers()['x-aurora-plan-completion'] !== '1') {
            await route.fallback();
            return;
        }
        // Forward the original request once, with its real cookies, CSRF
        // token and body. Never synthesize a reward or retry a mutation.
        const response = await route.fetch({ maxRedirects: 0, maxRetries: 0 });
        const body = await response.body();
        replies.push({ status: response.status(), body });
        await route.fulfill({ response, body });
    };
    await page.route(action, capture);
    try {
        await submit(page, button);
        expect(replies, `${label}: exactly one completion request`).toHaveLength(1);
        const { status, body } = replies[0];
        await test.info().attach(`${label}-http-response`, {
            body, contentType: 'application/json',
        });
        expect(status, `${label}: completion response`).toBe(200);
        const result = JSON.parse(body.toString('utf8'));
        expect(result.success).toBe(true);
        expect(Object.hasOwn(result, 'completion_notice')).toBe(true);
        return result.completion_notice;
    } finally {
        await page.unroute(action, capture);
    }
}
const taskRow = (page, name) => page.locator('.pl-task-preview').filter({ has: page.getByText(name, { exact: true }) });
const habitRow = (page, name) => page.locator('[data-habit-list] .pl-row').filter({ has: page.getByText(name, { exact: true }) });
// Observe actual rendered notices from the beginning of each new document.
// This observer does not change toast durations or manufacture notices.
async function observeRewards(page) {
    await page.addInitScript(() => {
        const seen = new Map();
        window.__e2eRewardNotices = [];
        let pending = false;
        function sample() {
            pending = false;
            const root = document.getElementById('aurora-system-toasts');
            if (!root) return;
            for (const node of root.querySelectorAll('[data-toast-kind]')) {
                const rect = node.getBoundingClientRect();
                const style = getComputedStyle(node);
                if (!rect.width || !rect.height || style.visibility !== 'visible' || style.display === 'none') continue;
                if (seen.has(node)) continue;
                const record = { kind: node.dataset.toastKind, text: node.textContent.trim() };
                seen.set(node, record);
                window.__e2eRewardNotices.push(record);
            }
        }
        const schedule = () => {
            if (!pending) { pending = true; requestAnimationFrame(sample); }
        };
        new MutationObserver(schedule).observe(document, { childList: true, subtree: true, attributes: true, attributeFilter: ['class', 'hidden', 'style'] });
        document.addEventListener('DOMContentLoaded', schedule, { once: true });
        window.addEventListener('load', schedule, { once: true });
    });
}
async function rewardEvidence(page, label) {
    const evidence = await page.evaluate(() => {
        const root = document.getElementById('aurora-system-toasts');
        const raw = root?.dataset.completionNotices ?? null;
        let payload = null;
        try { payload = JSON.parse(raw); } catch { }
        return {
            url: location.href, mode: document.body?.dataset.gamification,
            payload, rawPayload: raw, observed: window.__e2eRewardNotices ?? [],
            current: [...(root?.querySelectorAll('[data-toast-kind]') ?? [])].map(n => ({ kind: n.dataset.toastKind, text: n.textContent.trim() })),
        };
    });
    await test.info().attach(label, { body: JSON.stringify(evidence, null, 2), contentType: 'application/json' });
    return evidence;
}
async function assertRewards(page, xp, coins, label, notices) {
    try {
        await expect(page.locator('body')).toHaveAttribute('data-gamification', 'subtle');
        await rewardEvidence(page, `${label}-page-payload`);
        expect(Array.isArray(notices), 'Server must provide a completion payload').toBe(true);
        const kinds = notices.map(n => n.kind);
        expect(kinds.filter(k => k === 'activity'), 'Server activity notice').toHaveLength(1);
        expect(kinds.filter(k => k === 'xp'), 'Server XP notice').toHaveLength(1);
        expect(kinds.filter(k => k === 'coins'), 'Server coin notice').toHaveLength(coins > 0 ? 1 : 0);
        // Observe actual DOM notices, not just the payload. Auto-dismiss cannot erase this evidence.
        await expect.poll(async () => page.evaluate(() => window.__e2eRewardNotices.map(n => n.kind)), { message: 'Actual rendered activity and XP notices' }).toEqual(expect.arrayContaining(['activity', 'xp', ...(coins > 0 ? ['coins'] : [])]));
        const evidence = await rewardEvidence(page, `${label}-rendered`);
        const rendered = kind => evidence.observed.filter(n => n.kind === kind);
        expect(rendered('activity')).toHaveLength(1);
        expect(rendered('xp')).toHaveLength(1);
        expect(rendered('xp')[0].text).toMatch(new RegExp(`\\+${xp}\\s*XP\\b`, 'i'));
        expect(rendered('coins')).toHaveLength(coins > 0 ? 1 : 0);
        if (coins > 0) expect(rendered('coins')[0].text).toMatch(new RegExp(`\\+${coins}(?!\\d)`));
    } catch (error) {
        await rewardEvidence(page, `${label}-failure`);
        throw error;
    }
}
async function assertNoRewards(page, label, notices) {
    const evidence = await rewardEvidence(page, label);
    expect(notices, 'Undo must not return completion notices').toBeNull();
    expect(evidence.payload, 'Undo must not flash completion notices').toEqual([]);
    expect(evidence.observed.filter(n => ['activity', 'xp', 'coins'].includes(n.kind))).toEqual([]);
    await expect(toast(page, 'coins')).toHaveCount(0);
    await expect(toast(page, 'xp')).toHaveCount(0);
}
async function choose(page, selector) {
    const input = page.locator(selector);
    await input.locator('xpath=ancestor::label[1]').click();
    await expect(input).toBeChecked();
}

checked('LT login: native required errors stay beside inputs, then clear', async ({ page }) => {
    await goto(page, 'login');
    await page.locator('.auth-submit').click();
    await expect(page.locator('#email')).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#password')).toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('.auth-field').filter({ has: page.locator('#email') }).locator('.aurora-field-error, .auth-error')).toBeVisible();
    await page.locator('#email').fill(fx.accounts.subtle);
    await page.locator('#password').fill(fx.password);
    await expect(page.locator('#email')).not.toHaveAttribute('aria-invalid', 'true');
    await expect(page.locator('#password')).not.toHaveAttribute('aria-invalid', 'true');
});

checked('English login shows localized dashboard; wrong credentials show inline error', async ({ page }) => {
    await page.goto('/en/login');
    await page.locator('#email').fill(fx.accounts.other);
    await page.locator('#password').fill('incorrect-e2e');
    await submit(page, page.locator('.auth-submit'));
    await expect(page).toHaveURL(/\/en\/login/);
    await expect(page.locator('#email-error, .auth-field .aurora-field-error').first()).toBeVisible();
    await page.locator('#password').fill(fx.password);
    await submit(page, page.locator('.auth-submit'));
    await expect(page).toHaveURL(/\/en\/dashboard/);
    await expect(page.locator('html')).toHaveAttribute('lang', 'en');
});

checked('Authenticated onboarding hides irrelevant steps and completes', async ({ page }) => {
    await login(page, 'fresh');
    await expect(page).toHaveURL(/\/lt\/susipazinkime/);
    const start = page.locator('#onb-start');
    if (await start.isVisible()) await start.click();
    const game = page.locator('[data-code=gamification_level]');
    await expect(game).toBeVisible();
    await page.locator('#onb-next').click();
    await expect(page.locator('#onb-error')).toBeVisible();
    await choose(page, '[name="answers[gamification_level]"][value="hidden"]');
    await page.locator('#onb-next').click();
    await expect(page.locator('[data-code=priority_categories]')).toBeVisible();
    await expect(page.locator('[name="answers[xp_mode]"]').first()).toBeDisabled();
    await expect(page.locator('[name="answers[show_streak]"]').first()).toBeDisabled();
    await choose(page, '[name="answers[priority_categories][]"][value="none"]');
    await submit(page, page.locator('#onb-submit'));
    await expect(page).toHaveURL(/\/lt\/pradzia/);
    await expect(page.locator('body')).toHaveAttribute('data-gamification', 'hidden');
});

checked('Plan chooser opens and closes with Escape', async ({ page }) => {
    await login(page);
    await goto(page, taskList);
    await page.locator('[data-plan-create]').click();
    const dialog = page.locator('#plan-chooser');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('a[href$="/uzduotys/kurti"]')).toBeVisible();
    await page.keyboard.press('Escape');
    await expect(dialog).not.toBeVisible();
});

checked('Create, edit and archive a task using real form; inherit goal category', async ({ page }) => {
    await login(page);
    await goto(page, 'tasks/create');
    const form = page.locator('[data-plan-editor=task]');
    await expect(form).toHaveAttribute('data-enhanced', '1');
    await form.locator('input[name=title]').fill('E2E created task');
    await form.locator('select[name=category_id]').selectOption(String(fx.category));
    await form.locator('select[name=goal_id]').selectOption(String(fx.goal));
    await expect(form.locator('select[name=category_id]')).toHaveValue(String(fx.secondCategory));
    await expect(form.locator('select[name=category_id]')).toBeDisabled();
    await form.locator('select[name=goal_id]').selectOption('');
    await expect(form.locator('select[name=category_id]')).toBeEnabled();
    await form.locator('select[name=goal_id]').selectOption(String(fx.goal));
    await form.locator('[name=points]').fill('12');
    await choose(page, '[name=date_preset][value=today]');
    await expect(form.locator('[name=scheduled_on]')).toHaveValue(fx.today);
    await submit(page, form.locator('button[type=submit]').first());
    const row = taskRow(page, 'E2E created task');
    await expect(row).toBeVisible();
    await row.locator('summary').click();
    await expect(row.locator('.pl-task-preview-body')).toBeVisible();
    await row.locator('a[href$="/redaguoti"]').click();
    await expect(page.locator('select[name=category_id]')).toHaveValue(String(fx.secondCategory));
    await page.locator('input[name=title]').fill('E2E renamed task');
    await submit(page, page.locator('[data-plan-editor=task] button[type=submit]').first());
    const updated = taskRow(page, 'E2E renamed task');
    await expect(updated).toBeVisible();
    await updated.locator('summary').click();
    await updated.locator('a[href$="/redaguoti"]').click();
    await submit(page, page.locator('button[form=task-archive-form]'));
    await goto(page, 'plans?tab=tasks&status=archived');
    await expect(taskRow(page, 'E2E renamed task')).toBeVisible();
    await goto(page, taskList);
    await expect(taskRow(page, 'E2E renamed task')).toHaveCount(0);
});

checked('Goal form dynamically adds milestone and task, then saves them', async ({ page }) => {
    await login(page);
    await goto(page, 'goals/create');
    await page.locator('#gf-title').fill('E2E dynamic goal');
    await page.locator('#gf-category_id').selectOption(String(fx.category));
    await page.locator('#add-milestone').click();
    const stage = page.locator('#milestones-wrapper .milestone-block').last();
    await stage.locator('input[name$="[title]"]').first().fill('E2E milestone');
    await stage.locator('.add-task').click();
    await stage.locator('input[name*="[tasks]"][name$="[title]"]').last().fill('E2E nested task');
    await stage.locator('input[name*="[tasks]"][name$="[points]"]').last().fill('10');
    await submit(page, page.locator('#goal-form button[type=submit]'));
    await expect(page.locator('#gr-title')).toHaveText('E2E dynamic goal');
    await expect(page.getByText('E2E milestone', { exact: true })).toBeVisible();
    await expect(page.getByText('E2E nested task', { exact: true })).toBeVisible();
});

checked('Task first completion shows XP and coins; repeat completion shows only XP', async ({ page }) => {
    await observeRewards(page);
    await login(page);
    await goto(page, taskList);
    const button = taskRow(page, 'E2E reward task').locator('.pl-check');
    await expect(button).toHaveAttribute('aria-pressed', 'false');
    const first = await submitReward(page, button, 'task-first');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await assertRewards(page, 20, 2, 'task-first', first);
    const undo = await submitReward(page, button, 'task-undo');
    await expect(button).toHaveAttribute('aria-pressed', 'false');
    await assertNoRewards(page, 'task-undo', undo);
    const repeat = await submitReward(page, button, 'task-repeat');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await assertRewards(page, 20, 0, 'task-repeat', repeat);
    await expect(page.locator('dialog.aurora-celebration-dialog[open]')).toHaveCount(0);
});

checked('Habit first completion shows XP and coins; repeat completion shows only XP', async ({ page }) => {
    await observeRewards(page);
    await login(page);
    await goto(page, habitList);
    const button = habitRow(page, 'E2E reward habit').locator('.pl-check');
    await expect(button).toHaveAttribute('aria-pressed', 'false');
    const first = await submitReward(page, button, 'habit-first');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await assertRewards(page, 5, 1, 'habit-first', first);
    const undo = await submitReward(page, button, 'habit-undo');
    await expect(button).toHaveAttribute('aria-pressed', 'false');
    await assertNoRewards(page, 'habit-undo', undo);
    const repeat = await submitReward(page, button, 'habit-repeat');
    await expect(button).toHaveAttribute('aria-pressed', 'true');
    await assertRewards(page, 5, 0, 'habit-repeat', repeat);
});

checked('Quantity controls use AJAX and update meter without full reload until target', async ({ page }) => {
    await login(page);
    await goto(page, taskList);
    const group = page.locator(`[data-key="task-${fx.tasks.quantity}"]`);
    const increase = group.locator('button[value=increase]');
    const decrease = group.locator('button[value=decrease]');
    const value = group.locator('[data-quantity-value]');
    await expect(value).toHaveText('0');
    await expect(decrease).toBeDisabled();
    await page.evaluate(() => { window.__e2eDocument = 'original'; });
    for (const n of [2, 4]) {
        const [response] = await Promise.all([page.waitForResponse(r => r.url().endsWith(`/tasks/${fx.tasks.quantity}/toggle-complete`) && r.request().method() === 'POST'), increase.click()]);
        expect(response.ok()).toBeTruthy();
        expect((await response.json()).quantity_progress).toBe(n);
        await expect(value).toHaveText(String(n));
        await expect(group.locator('progress')).toHaveJSProperty('value', n);
        expect(await page.evaluate(() => window.__e2eDocument)).toBe('original');
        await expect(increase).toBeEnabled();
    }
    await Promise.all([page.waitForNavigation({ waitUntil: 'domcontentloaded' }), increase.click()]);
    await expect(value).toHaveText('5');
    await expect(increase).toBeDisabled();
    await expect(group.locator('progress')).toHaveJSProperty('value', 5);
});

checked('Hidden gamification mode shows confirmation but no XP or coin toast', async ({ page }) => {
    await login(page, 'hidden');
    await goto(page, taskList);
    await expect(page.locator('body')).toHaveAttribute('data-gamification', 'hidden');
    await submit(page, taskRow(page, 'E2E hidden task').locator('.pl-check'));
    await expect(page.locator('#aurora-system-toasts [data-toast-type=success]')).toBeVisible();
    await expect(toast(page, 'xp')).toHaveCount(0);
    await expect(toast(page, 'coins')).toHaveCount(0);
    await expect(page.locator('dialog.aurora-celebration-dialog[open]')).toHaveCount(0);
});

checked('Prominent mode opens level celebration; closing restores normal interaction', async ({ page }) => {
    await login(page, 'prominent');
    await goto(page, taskList);
    await expect(page.locator('body')).toHaveAttribute('data-gamification', 'prominent');
    await submit(page, taskRow(page, 'E2E prominent task').locator('.pl-check'));
    const dialog = page.locator('dialog.aurora-celebration-dialog[open]');
    await expect(dialog).toBeVisible();
    await expect(dialog.locator('[data-kind=level]')).toBeVisible();
    await dialog.locator('.aurora-celebration-close').click();
    await expect(dialog).toHaveCount(0);
    await expect(page.locator('[data-plan-create]')).toBeEnabled();
});

checked('Calendar changes dates via fetch without reloading document and supports back', async ({ page }) => {
    await login(page);
    await goto(page, `calendar?view=week&date=${fx.today}`);
    await page.evaluate(() => { window.__e2eCalendar = 'original'; });
    const nav = page.locator('[data-apc-fragment] a.apc-icon-button[data-apc-nav]').first();
    const before = page.url();
    const href = await nav.getAttribute('href');
    const [response] = await Promise.all([page.waitForResponse(r => r.request().headers()['x-aurora-planning-calendar'] === '1'), nav.click()]);
    expect(response.ok()).toBeTruthy();
    await expect(page).toHaveURL(new URL(href, before).href);
    expect(await page.evaluate(() => window.__e2eCalendar)).toBe('original');
    await Promise.all([page.waitForResponse(r => r.request().headers()['x-aurora-planning-calendar'] === '1'), page.goBack()]);
    await expect(page).toHaveURL(before);
    expect(await page.evaluate(() => window.__e2eCalendar)).toBe('original');
});

checked('Focus timer starts, pauses, survives navigation and stops via confirmation', async ({ page }) => {
    await login(page);
    await goto(page, 'focus');
    const main = page.locator('[data-focus-page]');
    const toggle = main.locator('[data-focus-action=toggle]');
    const stop = main.locator('[data-focus-action=stop]');
    const action = async (button, name) => {
        const [response] = await Promise.all([page.waitForResponse(r => r.url().endsWith('/focus/action') && r.request().method() === 'POST' && r.request().postDataJSON().action === name), button.click()]);
        expect(response.ok()).toBeTruthy();
        return response.json();
    };
    await expect(toggle).toBeEnabled();
    expect((await action(toggle, 'start')).active.status).toBe('running');
    await expect(main.locator('[data-focus-pause]')).toBeVisible();
    expect((await action(toggle, 'pause')).active.status).toBe('paused');
    await expect(main.locator('[data-focus-paused]')).toBeVisible();
    await page.reload();
    await expect(main.locator('[data-focus-paused]')).toBeVisible();
    await stop.click();
    const dialog = page.locator('[data-focus-confirm][open]');
    await expect(dialog).toBeVisible();
    await dialog.locator('button[value=cancel]').click();
    await expect(dialog).toHaveCount(0);
    await stop.click();
    expect((await action(dialog.locator('button[value=stop]'), 'stop')).active).toBeNull();
    await expect(stop).toBeDisabled();
});

checked('Mascot shop displays paid style, buys once, then allows free colour change', async ({ page }) => {
    await login(page, 'shop');
    await goto(page, 'mascot');
    const root = page.locator('[data-mascot-customizer]');
    await expect(root.locator('.mascot-shop-balance strong')).toHaveText('100');
    await choose(page, '#mascot-selection-form [name=hair][value=e2e_paid]');
    const buy = root.locator('button[value=buy]');
    await expect(buy).toBeVisible();
    await expect(buy.locator('[data-mascot-price]')).toHaveText('30');
    await expect(buy).toBeEnabled();
    await submit(page, buy);
    await expect(root.locator('.mascot-shop-balance strong')).toHaveText('70');
    await expect(root.locator('[name=hair][value=e2e_paid]')).toBeChecked();
    await expect(buy).not.toBeVisible();
    const color = root.locator('#mascot-hair-color');
    // The accessible select may be visually replaced by swatches in the enhanced UI.
    if (await color.isVisible()) await color.selectOption('brown');
    else await root.locator('[data-hair-swatches] button').nth(1).click();
    await expect(color).toHaveValue('brown');
    await submit(page, root.locator('button[value=save]'));
    await expect(root.locator('.mascot-shop-balance strong')).toHaveText('70');
    await expect(color).toHaveValue('brown');
});

checked('Mascot insufficient balance disables purchase', async ({ page }) => {
    await login(page, 'poor');
    await goto(page, 'mascot');
    const root = page.locator('[data-mascot-customizer]');
    await choose(page, '#mascot-selection-form [name=hair][value=e2e_paid]');
    await expect(root.locator('[data-mascot-insufficient]')).toBeVisible();
    await expect(root.locator('button[value=buy]')).toBeDisabled();
    await expect(root.locator('.mascot-shop-balance strong')).toHaveText('0');
});

checked('Unauthorized task mutation, admin access and missing CSRF token are blocked', async ({ page }) => {
    await login(page);
    await goto(page, taskList);
    const token = await page.locator(`form[action$="/tasks/${fx.tasks.reward}/toggle-complete"] input[name=_token]`).inputValue();
    const denied = await page.request.post(route(`tasks/${fx.tasks.other}/toggle-complete`), { data: { completed: true }, headers: { 'X-CSRF-TOKEN': token, Accept: 'application/json' } });
    expect(denied.status()).toBe(403);
    const csrf = await page.request.post(route(`tasks/${fx.tasks.reward}/toggle-complete`), { data: { completed: true }, headers: { Accept: 'application/json' } });
    expect(csrf.status()).toBe(419);
    const admin = await page.request.get(route('admin'), { headers: { Accept: 'application/json' } });
    expect(admin.status()).toBe(403);
});

checked('Community participation can be joined and left from privacy page', async ({ page }) => {
    await login(page);
    await goto(page, 'profile/privacy');
    const form = page.locator('form[action$="/profile/privacy"]');
    const checkbox = form.locator('input[type=checkbox][name=participate]');
    await expect(checkbox).not.toBeChecked();
    await checkbox.locator('xpath=ancestor::label[1]').click();
    await submit(page, form.locator('button[type=submit]'));
    await expect(checkbox).toBeChecked();
    await checkbox.locator('xpath=ancestor::label[1]').click();
    await submit(page, form.locator('button[type=submit]'));
    await expect(checkbox).not.toBeChecked();
});

checked('Admin translations page select-all and deselect controls update action bar', async ({ page }) => {
    await login(page, 'admin');
    await goto(page, 'admin/translations');
    const all = page.locator('#translation-select-all');
    const rows = page.locator('[data-translation-select]');
    await expect(all).toBeVisible();
    expect(await rows.count()).toBeGreaterThan(0);
    await all.check();
    await expect(page.locator('#translation-bulk-actions')).toBeVisible();
    expect(await rows.evaluateAll(items => items.every(row => row.checked))).toBeTruthy();
    await all.uncheck();
    await expect(page.locator('#translation-bulk-actions')).not.toBeVisible();
    expect(await rows.evaluateAll(items => items.every(row => !row.checked))).toBeTruthy();
});

// Report the actual width and overflowing DOM elements instead of only a boolean.
// Do not suppress horizontal overflow or modify production CSS to make this pass.
async function inspectMobile(page, label) {
    await page.evaluate(async () => {
        await document.fonts.ready;
        await new Promise(resolve => requestAnimationFrame(() => requestAnimationFrame(resolve)));
    });
    const layout = await page.evaluate(() => {
        const width = document.documentElement.clientWidth;
        const round = x => Math.round(x * 10) / 10;
        const describe = el => ({ tag: el.tagName.toLowerCase(), id: el.id || undefined, class: el.getAttribute('class') || undefined });
        const elements = [...document.querySelectorAll('body *')].flatMap(el => {
            const r = el.getBoundingClientRect();
            if (!r.width || !r.height || r.right <= width + 2 && r.left >= -2) return [];
            const style = getComputedStyle(el);
            if (style.visibility === 'hidden' || style.display === 'none') return [];
            let clippingAncestor = null;
            for (let parent = el.parentElement; parent && parent !== document.body; parent = parent.parentElement) {
                if (['auto', 'scroll', 'hidden', 'clip'].includes(getComputedStyle(parent).overflowX)) {
                    const bounds = parent.getBoundingClientRect();
                    if (bounds.left >= -2 && bounds.right <= width + 2) { clippingAncestor = describe(parent); break; }
                }
            }
            return [{ ...describe(el), left: round(r.left), right: round(r.right), width: round(r.width), overflowX: style.overflowX, position: style.position, clippingAncestor, text: el.childElementCount === 0 ? el.textContent.trim().slice(0, 100) : undefined }];
        });
        return {
            url: location.href, viewport: width, innerWidth: window.innerWidth, documentWidth: document.documentElement.scrollWidth, bodyWidth: document.body.scrollWidth,
            offerOpen: !!document.querySelector('.motivation-overlay'),
            cssLoaded: [...document.styleSheets].length,
            outside: elements.filter(e => !e.clippingAncestor).sort((a, b) => Math.max(b.right - width, -b.left) - Math.max(a.right - width, -a.left)).slice(0, 30),
            insideScrollable: elements.filter(e => e.clippingAncestor).slice(0, 15)
        };
    });
    await test.info().attach(`${label}-layout`, { body: JSON.stringify(layout, null, 2), contentType: 'application/json' });
    if (layout.documentWidth > layout.innerWidth + 2) {
        console.log(`${label}: viewport ${layout.innerWidth}px, document ${layout.documentWidth}px`, JSON.stringify(layout.outside.slice(0, 8)));
        await test.info().attach(`${label}-screenshot`, { body: await page.screenshot(), contentType: 'image/png' });
    }
    expect.soft(layout.documentWidth, `${label}: document width (viewport ${layout.innerWidth}px); see layout attachment`).toBeLessThanOrEqual(layout.innerWidth + 2);
}
checked('Mobile viewport: dashboard and task list stay within horizontal viewport', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 });
    await login(page, 'other');
    await goto(page, 'dashboard');
    await inspectMobile(page, 'dashboard-initial');
    const later = page.locator('.motivation-invitation form[action$="/motivation/later"] button[type=submit]');
    if (await later.isVisible()) {
        await submit(page, later);
        await expect(page.locator('.motivation-overlay')).toHaveCount(0);
        await inspectMobile(page, 'dashboard-after-offer');
    }
    await goto(page, taskList);
    await inspectMobile(page, 'task-list');
});
