import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import net from 'node:net';
import { randomBytes } from 'node:crypto';
import { spawn, spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const cli = path.join(root, 'node_modules', '@playwright', 'test', 'cli.js');
const port = 18081, vitePort = 15300;
const base = `http://127.0.0.1:${port}`;
const marker = randomBytes(24).toString('hex');
const report = path.join(root, 'test-results', 'aurora-e2e-server');
const children = [];
let sandbox;
const env = Object.fromEntries(Object.entries(process.env).filter(([key]) => !/^(APP_|DB_|DATABASE_|CACHE_|SESSION_|QUEUE_|MAIL_|LOG_|VITE_|FILESYSTEM_|REDIS_|BROADCAST_|AWS_|LARAVEL_|VIEW_|COMPOSER_|PHP_CLI_SERVER_WORKERS)/i.test(key)));
const args = process.argv.slice(2);
const csvIndex = args.indexOf('--translations');
let csv;
if (csvIndex !== -1) {
    csv = path.resolve(args[csvIndex + 1] || '');
    if (!fs.statSync(csv).isFile()) throw new Error('Expected a translation CSV file.');
    args.splice(csvIndex, 2);
}
function available(p) {
    return new Promise((resolve, reject) => {
        const s = net.createServer();
        s.once('error', () => reject(new Error(`Port ${p} is already in use. Stop that process before testing.`)));
        s.listen(p, '127.0.0.1', () => s.close(resolve));
    });
}
function command(exe, argv, cwd, childEnv = env) {
    const result = spawnSync(exe, argv, { cwd, env: childEnv, stdio: 'inherit', windowsHide: true });
    if (result.error) throw result.error;
    if (result.status !== 0) throw new Error(`${exe} exited with ${result.status}`);
}
function start(exe, argv, cwd, log) {
    const fd = fs.openSync(path.join(report, log), 'w');
    const child = spawn(exe, argv, { cwd, env, stdio: ['ignore', fd, fd], windowsHide: true });
    fs.closeSync(fd);
    child.on('error', error => console.error(error));
    children.push(child);
    return child;
}
async function waitHttp(url, child) {
    for (let i = 0; i < 120; i++) {
        if (child.exitCode !== null || child.signalCode !== null) throw new Error(`Server stopped: ${url}. See ${report}`);
        try { const r = await fetch(url, { signal: AbortSignal.timeout(1500) }); if (r.ok) return; } catch { }
        await new Promise(resolve => setTimeout(resolve, 500));
    }
    throw new Error(`Server not ready: ${url}. See ${report}`);
}
function cleanup() {
    for (const child of children.reverse()) {
        if (child.pid && child.exitCode === null) {
            if (process.platform === 'win32') spawnSync('taskkill', ['/PID', String(child.pid), '/T', '/F'], { stdio: 'ignore' });
            else child.kill('SIGTERM');
        }
    }
    if (sandbox) {
        try { fs.rmSync(sandbox, { recursive: true, force: true, maxRetries: 5, retryDelay: 400 }); }
        catch { console.warn(`Temporary project retained at ${sandbox}; delete it after stopping any test processes.`); }
    }
}
process.on('SIGINT', () => { cleanup(); process.exit(130); });
process.on('SIGTERM', () => { cleanup(); process.exit(143); });
try {
    if (!fs.existsSync(cli)) throw new Error('Run npm.cmd install --save-dev @playwright/test first.');
    if (!fs.existsSync(path.join(root, 'vendor/autoload.php'))) throw new Error('Run composer install first.');
    await available(port); await available(vitePort);
    fs.mkdirSync(report, { recursive: true });
    sandbox = fs.mkdtempSync(path.join(os.tmpdir(), 'aur-e2e-'));
    console.log(`Isolated project: ${sandbox}`);
    // Copy source and installed packages, never the existing .env, SQLite files,
    // storage, Git history, or public storage symlink. No junctions to the original project.
    const sources = ['app', 'bootstrap', 'config', 'database/migrations', 'database/baseline', 'database/data', 'database/seeders', 'database/factories', 'docs/legal', 'scripts/build-skeleton-templates.php', 'resources', 'routes', 'public', 'vendor', 'node_modules', 'lang', 'artisan', 'composer.json', 'composer.lock', 'package.json', 'package-lock.json', 'vite.config.js', 'postcss.config.js', 'tailwind.config.js', 'jsconfig.json', 'tsconfig.json'];
    for (const rel of ['database/data/translation-catalog.json', 'docs/legal', 'scripts/build-skeleton-templates.php']) {
        if (!fs.existsSync(path.join(root, rel))) throw new Error(`Missing required E2E source: ${rel}`);
    }
    for (const rel of sources) {
        const src = path.join(root, rel);
        if (!fs.existsSync(src)) continue;
        fs.cpSync(src, path.join(sandbox, rel), {
            recursive: true, filter: source => {
                const relative = path.relative(root, source).replaceAll('\\', '/');
                if (/^(?:bootstrap\/cache|public\/(?:storage|hot|build)|node_modules\/\.cache|node_modules\/\.vite)(?:\/|$)/.test(relative)) return false;
                if (/\.(?:sqlite(?:3)?|db)(?:-wal|-shm|-journal)?$/i.test(relative)) return false;
                return !fs.lstatSync(source).isSymbolicLink();
            }
        });
    }
    for (const dir of ['bootstrap/cache', 'storage/app/private', 'storage/app/public', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs', 'database']) fs.mkdirSync(path.join(sandbox, dir), { recursive: true });
    const db = path.join(sandbox, 'database', 'e2e.sqlite');
    fs.writeFileSync(db, '', { flag: 'wx' });
    fs.writeFileSync(path.join(sandbox, '.aurora-e2e-marker'), 'isolated');
    fs.writeFileSync(path.join(sandbox, 'public', '__aurora_e2e_token.txt'), marker);
    const local = {
        APP_NAME: 'Aurora E2E', APP_ENV: 'e2e', APP_KEY: 'base64:' + randomBytes(32).toString('base64'), APP_DEBUG: 'true', APP_URL: base,
        APP_LOCALE: 'lt', APP_FALLBACK_LOCALE: 'lt', APP_MAINTENANCE_DRIVER: 'file', DB_CONNECTION: 'sqlite', DB_DATABASE: db.replaceAll('\\', '/'), DB_URL: '', DB_FOREIGN_KEYS: 'true',
        CACHE_STORE: 'file', SESSION_DRIVER: 'file', SESSION_COOKIE: 'aurora_e2e_session', SESSION_SECURE_COOKIE: 'false', SESSION_DOMAIN: 'null', QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'array', LOG_CHANNEL: 'single', FILESYSTEM_DISK: 'local', BCRYPT_ROUNDS: '4', BROADCAST_CONNECTION: 'log'
    };
    // Pass settings to PHP explicitly, not via a copy of the user's environment.
    Object.assign(env, local);
    fs.writeFileSync(path.join(sandbox, '.env'), Object.entries(local).map(([k, v]) => `${k}=${JSON.stringify(v)}`).join('\n') + '\n');
    fs.copyFileSync(path.join(root, 'tests/e2e/seed.php'), path.join(sandbox, 'e2e-seed.php'));
    command('php', ['e2e-seed.php', ...(csv ? [csv] : [])], sandbox);
    command('php', ['scripts/build-skeleton-templates.php'], sandbox);
    // Build in the temporary copy only; the working project's Vite files are untouched.
    command(process.execPath, [path.join(sandbox, 'node_modules/vite/bin/vite.js'), 'build'], sandbox);
    const vite = start(process.execPath, [path.join(sandbox, 'node_modules/vite/bin/vite.js'), '--host', '127.0.0.1', '--port', String(vitePort), '--strictPort'], sandbox, 'vite.log');
    await waitHttp(`http://127.0.0.1:${vitePort}/@vite/client`, vite);
    if (!fs.existsSync(path.join(sandbox, 'public/hot'))) throw new Error('Isolated Vite hot file was not generated.');
    // Use the Laravel server router in the copied public directory.
    const php = start('php', ['-S', `127.0.0.1:${port}`, path.join(sandbox, 'vendor/laravel/framework/src/Illuminate/Foundation/resources/server.php')], path.join(sandbox, 'public'), 'laravel.log');
    await waitHttp(`${base}/up`, php);
    const proof = await fetch(`${base}/__aurora_e2e_token.txt`, { signal: AbortSignal.timeout(2000) });
    if (!proof.ok || await proof.text() !== marker) throw new Error('The PHP server is not the isolated project. Tests will not run.');
    const playwrightEnv = { ...process.env, AURORA_E2E_URL: base, AURORA_E2E_FIXTURES: path.join(sandbox, 'e2e-fixtures.json') };
    const run = spawn(process.execPath, [cli, 'test', '--config', path.join(root, 'tests/e2e/playwright.config.mjs'), ...args], { cwd: root, env: playwrightEnv, stdio: 'inherit', windowsHide: true });
    children.push(run);
    const code = await new Promise((resolve, reject) => { run.once('error', reject); run.once('exit', c => resolve(c ?? 1)); });
    process.exitCode = code;
} catch (error) {
    console.error(error.message || error);
    console.error(`Server logs (if started): ${report}`);
    process.exitCode = 1;
} finally { cleanup(); }
