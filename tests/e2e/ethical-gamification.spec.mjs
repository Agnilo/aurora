import { test, expect } from '@playwright/test';
import fs from 'node:fs';

const base = 'http://127.0.0.1:18081';
if (process.env.AURORA_E2E_URL !== base || !process.env.AURORA_E2E_FIXTURES) {
    throw new Error('Use node tests/e2e/run.mjs ethical-gamification.spec.mjs');
}
const fx = JSON.parse(fs.readFileSync(process.env.AURORA_E2E_FIXTURES, 'utf8'));

async function openProgress(page, account, locale) {
    await page.goto(`${base}/${locale}/login`);
    await page.locator('#email').fill(fx.accounts[account]);
    await page.locator('#password').fill(fx.password);
    await Promise.all([
        page.waitForURL(new RegExp(`/${locale}/(?:dashboard|pradzia)(?:[?#]|$)`)),
        page.locator('form.auth-form button[type=submit]').click(),
    ]);
    const response = await page.goto(`${base}/${locale}/progress`);
    expect(response?.status()).toBe(200);
    await page.waitForFunction(() => !!window.AuroraToast);
}

for (const [account, locale, viewport, title] of [
    ['subtle', 'lt', { width: 1440, height: 900 }, 'Kaip skaičiuojami apdovanojimai?'],
    ['prominent', 'en', { width: 390, height: 844 }, 'How are rewards calculated?'],
]) {
    test(`Reward modal: ${account}, ${locale}, ${viewport.width}px`, async ({ page }) => {
        await page.setViewportSize(viewport);
        await openProgress(page, account, locale);
        const trigger = page.locator('[data-reward-rules-open]');
        const dialog = page.locator('#ap-reward-rules-dialog');
        const section = page.locator('.ap-progress-game');
        await expect(trigger).toHaveText(title);
        await expect(dialog).not.toBeVisible();
        await trigger.scrollIntoViewIfNeeded();
        const initial = await section.boundingBox();
        expect(initial).not.toBeNull();
        await trigger.focus();
        await page.keyboard.press('Enter');
        await expect(dialog).toBeVisible();
        await expect(dialog).toHaveAccessibleName(title);
        expect(await dialog.evaluate(el => el.matches(':modal'))).toBe(true);
        await expect(dialog.locator('[data-reward-activity="task_completed"]')).toHaveText('2');
        await expect(dialog.locator('[data-reward-activity="habit_completed"]')).toHaveText('1');
        await expect(dialog.locator('[data-streak-reward-rules]')).toBeVisible();
        const shown = await section.boundingBox();
        expect(Math.abs(shown.height - initial.height)).toBeLessThanOrEqual(1);
        const rect = await dialog.boundingBox();
        expect(rect.x).toBeGreaterThanOrEqual(-1);
        expect(rect.y).toBeGreaterThanOrEqual(-1);
        expect(rect.x + rect.width).toBeLessThanOrEqual(viewport.width + 1);
        expect(rect.y + rect.height).toBeLessThanOrEqual(viewport.height + 1);
        await page.keyboard.press('Tab');
        // Native dialog may place focus in the browser chrome; it must not enter the background page.
        expect(await page.evaluate(() => document.activeElement === document.body || document.querySelector('#ap-reward-rules-dialog').contains(document.activeElement))).toBe(true);
        await page.keyboard.press('Escape');
        await expect(dialog).not.toBeVisible();
        await expect(trigger).toBeFocused();
        await trigger.click();
        await dialog.locator('.ap-reward-rules-close').click();
        await expect(dialog).not.toBeVisible();
        await trigger.click();
        const openRect = await dialog.boundingBox();
        const outside = [[1, 1], [viewport.width - 2, 1], [1, viewport.height - 2]].find(([x, y]) => x < openRect.x || x > openRect.x + openRect.width || y < openRect.y || y > openRect.y + openRect.height);
        expect(outside, 'A backdrop point exists outside the dialog').toBeDefined();
        await page.mouse.click(...outside);
        await expect(dialog).not.toBeVisible();
        await expect(trigger).toBeFocused();
    });
}

test('Progress-only mode does not expose reward rules', async ({ page }) => {
    await openProgress(page, 'hidden', 'lt');
    await expect(page.locator('[data-reward-rules]')).toHaveCount(0);
    await expect(page.locator('#ap-reward-rules-dialog')).toHaveCount(0);
});
