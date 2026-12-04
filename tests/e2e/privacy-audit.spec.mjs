import { test, expect } from '@playwright/test';
import fs from 'node:fs';

// Run only with Aurora's existing isolated E2E runner.
const base = 'http://127.0.0.1:18081';
if (process.env.AURORA_E2E_URL !== base || !process.env.AURORA_E2E_FIXTURES) {
    throw new Error('Use node tests/e2e/run.mjs privacy-audit.spec.mjs');
}
const fx = JSON.parse(fs.readFileSync(process.env.AURORA_E2E_FIXTURES, 'utf8'));
const allowed = new Set([base, 'http://127.0.0.1:15300']);
const cases = [
    ['guest', null, ['/lt', '/en', '/lt/login', '/lt/onboarding']],
    ['user', 'subtle', ['/lt/dashboard', '/lt/plans?tab=goals', '/lt/plans?tab=tasks&status=all',
        '/lt/plans?tab=habits&status=active', '/lt/calendar', '/lt/focus', '/lt/progress',
        '/lt/progress/motivation', '/lt/profile/personalization', '/lt/profile/privacy',
        '/lt/mascot', '/lt/profile/badges', '/lt/leaderboard']],
    ['admin', 'admin', ['/lt/admin', '/lt/admin/users', '/lt/admin/translations',
        '/lt/admin/gamification/levels', '/lt/admin/gamification/coin-rewards',
        '/lt/admin/gamification/mascot-items', '/lt/admin/gamification/badges']],
];

test.use({ serviceWorkers: 'block' });

for (const [name, account, paths] of cases) {
    test(`Privacy audit: ${name}`, async ({ context, page }, testInfo) => {
        test.setTimeout(180000);
        const external = new Map();
        const sockets = new Set();
        const failedLocal = new Set();
        const pages = [];
        let current = 'initial';
        const noteExternal = (url, kind) => {
            const parsed = new URL(url);
            const key = `${current} | ${parsed.origin} | ${kind}`;
            external.set(key, (external.get(key) ?? 0) + 1);
        };
        await context.route('**/*', async route => {
            const request = route.request();
            const url = new URL(request.url());
            if (['http:', 'https:'].includes(url.protocol) && !allowed.has(url.origin)) {
                noteExternal(request.url(), request.resourceType());
                // No third-party HTTP requests or request bodies leave the test browser.
                await route.abort('blockedbyclient');
            } else {
                await route.continue();
            }
        });
        await context.routeWebSocket('**/*', ws => {
            const url = new URL(ws.url());
            const httpOrigin = url.origin.replace(/^ws:/, 'http:').replace(/^wss:/, 'https:');
            if (!allowed.has(httpOrigin)) {
                sockets.add(`${current} | ${url.origin}`);
                ws.close();
            } else {
                ws.connectToServer();
            }
        });
        context.on('requestfailed', request => {
            const url = new URL(request.url());
            if (allowed.has(url.origin)) failedLocal.add(`${current} | ${url.pathname} | ${request.failure()?.errorText ?? 'unknown'}`);
        });
        const capture = async () => {
            // No cookie values, storage contents, tokens, emails or form fields in the report.
            const storage = await page.evaluate(async () => {
                const safeKeys = getter => { try { return Object.keys(getter()).sort(); } catch { return []; } };
                const dbs = typeof indexedDB.databases === 'function' ? await indexedDB.databases().catch(() => []) : [];
                return {
                    localStorageKeys: safeKeys(() => localStorage),
                    sessionStorageKeys: safeKeys(() => sessionStorage),
                    indexedDBNames: dbs.map(db => db.name).filter(Boolean).sort(),
                    cacheNames: typeof caches !== 'undefined' ? await caches.keys().catch(() => []) : [],
                    externalResourceHints: [...document.querySelectorAll('link[rel="preconnect"], link[rel="dns-prefetch"], link[rel="prefetch"], link[rel="preload"], link[rel="modulepreload"]')]
                        .map(link => ({ rel: link.rel, origin: new URL(link.href, location.href).origin })),
                    fonts: [...document.fonts].map(font => ({ family: font.family, weight: font.weight, status: font.status })),
                };
            });
            const cookies = (await context.cookies()).map(({ name, domain, path, expires, httpOnly, secure, sameSite }) => ({
                name, domain, path, persistence: expires === -1 ? 'session' : 'persistent',
                // Approximate remaining lifetime in seconds (no cookie values).
                remainingSeconds: expires === -1 ? null : Math.max(0, Math.round(expires - Date.now() / 1000)),
                httpOnly, secure, sameSite,
            }));
            pages.push({ page: current, cookies, ...storage });
        };
        try {
            if (account) {
                current = 'login';
                await page.goto('/lt/login', { waitUntil: 'load' });
                await page.locator('#email').fill(fx.accounts[account]);
                await page.locator('#password').fill(fx.password);
                await Promise.all([
                    page.waitForURL(/\/lt\/dashboard(?:[?#]|$)/),
                    page.locator('form.auth-form button[type=submit]').click(),
                ]);
            }
            for (const pathname of paths) {
                current = pathname;
                const response = await page.goto(pathname, { waitUntil: 'load' });
                expect(response?.status(), pathname).toBe(200);
                expect(new URL(page.url()).pathname.replace(/\/$/, '')).toBe(new URL(pathname, base).pathname.replace(/\/$/, ''));
                await page.evaluate(() => Promise.race([document.fonts.ready, new Promise(resolve => setTimeout(resolve, 5000))]));
                // Allow scripts to initialize before recording the snapshot.
                await page.waitForTimeout(500);
                await capture();
            }
        } finally {
            const hints = [...new Set(pages.flatMap(p => p.externalResourceHints.filter(h => !allowed.has(h.origin)).map(h => `${p.page} | ${h.rel} | ${h.origin}`)))];
            const report = {
                case: name, environment: 'isolated local HTTP / Vite dev',
                externalRequests: [...external].map(([key, count]) => ({ key, count })),
                externalWebSockets: [...sockets], externalResourceHints: hints,
                failedLocalRequests: [...failedLocal], pages,
            };
            const file = testInfo.outputPath('privacy-audit.json');
            fs.writeFileSync(file, JSON.stringify(report, null, 2), 'utf8');
            await testInfo.attach('privacy-audit.json', { path: file, contentType: 'application/json' });
            const names = [...new Set(pages.flatMap(p => p.cookies.map(c => c.name)))];
            const storageKeys = [...new Set(pages.flatMap(p => p.localStorageKeys))];
            console.log(`[PRIVACY] ${name}: ${pages.length}/${paths.length} pages, ${external.size} external request groups, ${sockets.size} external sockets, ${hints.length} external resource hints`);
            console.log(`  Cookies: ${names.join(', ') || '(none)'}`);
            console.log(`  localStorage: ${storageKeys.join(', ') || '(none)'}`);
            for (const [key, count] of external) console.log(`  BLOCKED ${key} (${count})`);
            for (const hint of hints) console.log(`  HINT ${hint}`);
        }
        expect(external.size, 'External HTTP request groups').toBe(0);
        expect(sockets.size, 'External WebSocket origins').toBe(0);
        expect(pages.flatMap(p => p.externalResourceHints).filter(h => !allowed.has(h.origin)), 'External resource hints').toEqual([]);
    });
}
