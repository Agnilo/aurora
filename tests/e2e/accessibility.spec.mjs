import { test, expect } from '@playwright/test';
import AxeBuilder from '@axe-core/playwright';
import fs from 'node:fs';

const fx = JSON.parse(fs.readFileSync(process.env.AURORA_E2E_FIXTURES, 'utf8'));
const tags = ['wcag2a', 'wcag2aa', 'wcag21a', 'wcag21aa', 'wcag22aa'];
const cases = [
    ['welcome', '/lt', null],
    ['login-lt', '/lt/login', null],
    ['login-en', '/en/login', null],
    ['onboarding', '/lt/onboarding', null],
    ['dashboard', '/lt/dashboard', 'subtle'],
    ['goals', '/lt/plans?tab=goals', 'subtle'],
    ['tasks', '/lt/plans?tab=tasks&status=all', 'subtle'],
    ['task-create', '/lt/tasks/create', 'subtle'],
    ['habits', '/lt/plans?tab=habits&status=active', 'subtle'],
    ['calendar', '/lt/calendar', 'subtle'],
    ['focus', '/lt/focus', 'subtle'],
    ['progress', '/lt/progress', 'subtle'],
    ['personalization', '/lt/profile/personalization', 'subtle'],
    ['mascot', '/lt/mascot', 'shop'],
    ['admin-coin-rewards', '/lt/admin/gamification/coin-rewards', 'admin'],
    ['mobile-dashboard', '/lt/dashboard', 'subtle', true],
    ['mobile-tasks', '/lt/plans?tab=tasks&status=all', 'subtle', true],
];

async function login(page, account) {
    await page.goto('/lt/login', { waitUntil: 'domcontentloaded' });
    await page.locator('#email').fill(fx.accounts[account]);
    await page.locator('#password').fill(fx.password);
    await Promise.all([
        page.waitForURL(/\/lt\/dashboard(?:[?#]|$)/),
        page.locator('form.auth-form button[type=submit]').click(),
    ]);
}

for (const [name, url, account, mobile] of cases) {
    test(`Accessibility audit: ${name}`, async ({ page }, testInfo) => {
        test.setTimeout(90000);
        if (mobile) await page.setViewportSize({ width: 390, height: 844 });
        if (account) await login(page, account);
        const response = await page.goto(url, { waitUntil: 'load' });
        expect(response?.status()).toBe(200);
        const actual = new URL(page.url());
        const expected = new URL(url, process.env.AURORA_E2E_URL);
        expect(actual.origin).toBe(expected.origin);
        expect(actual.pathname.replace(/\/$/, '')).toBe(expected.pathname.replace(/\/$/, ''));
        for (const [key, value] of expected.searchParams) {
            expect(actual.searchParams.get(key)).toBe(value);
        }
        await page.evaluate(() => Promise.race([
            document.fonts.ready,
            new Promise(resolve => setTimeout(resolve, 5000)),
        ]));
        const result = await new AxeBuilder({ page }).withTags(tags).analyze();
        const report = {
            name,
            path: actual.pathname + actual.search,
            viewport: page.viewportSize(),
            axeVersion: result.testEngine.version,
            tags,
            passedRules: result.passes.length,
            violations: result.violations,
            incomplete: result.incomplete,
            inapplicableRules: result.inapplicable.length,
        };
        const file = testInfo.outputPath('accessibility.json');
        fs.writeFileSync(file, JSON.stringify(report, null, 2), 'utf8');
        await testInfo.attach('accessibility.json', { path: file, contentType: 'application/json' });
        const nodes = result.violations.reduce((sum, rule) => sum + rule.nodes.length, 0);
        console.log(`[AXE] ${name}: ${result.violations.length} violated rules, ${nodes} affected nodes, ${result.incomplete.length} rules requiring review`);
        for (const rule of result.violations) {
            console.log(`  ${rule.impact ?? 'unknown'} | ${rule.id} | ${rule.nodes.length} nodes`);
        }
        // Inventory mode: a completed scan passes regardless of findings. The JSON
        // reports retain every violation and incomplete result for remediation.
        expect(result.passes.length + result.violations.length + result.incomplete.length).toBeGreaterThan(0);
    });
}
