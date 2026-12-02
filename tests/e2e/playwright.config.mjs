import { defineConfig, devices } from '@playwright/test';
import path from 'node:path';
import fs from 'node:fs';
import { fileURLToPath } from 'node:url';
const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
// Never run against a developer's normal server or a remote URL.
if (process.env.AURORA_E2E_URL !== 'http://127.0.0.1:18081' || !process.env.AURORA_E2E_FIXTURES || !fs.existsSync(process.env.AURORA_E2E_FIXTURES)) {
    throw new Error('Use node tests/e2e/run.mjs to start the isolated test environment.');
}
export default defineConfig({
    testDir: '.', testMatch: '**/*.spec.mjs', workers: 1, fullyParallel: false, retries: 0,
    timeout: 60000, expect: { timeout: 10000 },
    reporter: [['list'], ['html', { outputFolder: path.join(root, 'playwright-report/aurora-e2e'), open: 'never' }]],
    outputDir: path.join(root, 'test-results/aurora-e2e'),
    use: { ...devices['Desktop Chrome'], baseURL: process.env.AURORA_E2E_URL, screenshot: 'only-on-failure', trace: 'retain-on-failure', reducedMotion: 'reduce' },
});
