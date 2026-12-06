import fs from 'node:fs';
import path from 'node:path';
import os from 'node:os';
import { randomBytes } from 'node:crypto';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const env = Object.fromEntries(Object.entries(process.env).filter(([key]) => !/^(APP_|DB_|DATABASE_|CACHE_|SESSION_|QUEUE_|MAIL_|LOG_|VITE_|FILESYSTEM_|REDIS_|BROADCAST_|AWS_|LARAVEL_|VIEW_|COMPOSER_|MEMCACHED_|AURORA_|PHP_CLI_SERVER_WORKERS)/i.test(key)));
let sandbox;
const report = { passed: false, scope: 'isolated SQLite CLI installation and reseed; installed dependencies reused; no HTTP or frontend build', stages: [] };
const target = path.join(root, 'aurora-fresh-install-audit.json');
function command(stage, args) {
    console.log(`\n${stage}`);
    const result = spawnSync('php', args, { cwd: sandbox, env, stdio: 'inherit', windowsHide: true });
    report.stages.push({ stage, exit_code: result.status });
    if (result.error) throw result.error;
    if (result.status !== 0) throw new Error(`${stage} failed (exit ${result.status}).`);
}
try {
    sandbox = fs.mkdtempSync(path.join(os.tmpdir(), 'aurora-fresh-'));
    console.log(`Isolated project: ${sandbox}`);
    const required = ['app', 'bootstrap', 'config', 'database/migrations', 'database/baseline', 'database/seeders', 'database/data', 'database/factories', 'resources', 'routes', 'public', 'vendor', 'artisan', 'composer.json', 'composer.lock'];
    for (const rel of [...required, 'docs/legal', 'lang']) {
        const source = path.join(root, rel);
        if (!fs.existsSync(source)) {
            if (required.includes(rel)) throw new Error(`Missing required path: ${rel}`);
            continue;
        }
        fs.cpSync(source, path.join(sandbox, rel), {
            recursive: true, filter: file => {
                const relative = path.relative(root, file).replaceAll('\\', '/');
                if (/^(?:bootstrap\/cache|public\/(?:storage|hot|build))(?:\/|$)/.test(relative)) return false;
                if (/\.(?:sqlite(?:3)?|db)(?:-wal|-shm|-journal)?$/i.test(relative) || /(?:^|\/)\.env(?:\.|$)/i.test(relative)) return false;
                return !fs.lstatSync(file).isSymbolicLink();
            }
        });
    }
    for (const dir of ['bootstrap/cache', 'storage/app/public', 'storage/app/private', 'storage/framework/cache/data', 'storage/framework/sessions', 'storage/framework/views', 'storage/logs']) fs.mkdirSync(path.join(sandbox, dir), { recursive: true });
    const db = path.join(sandbox, 'database', 'fresh.sqlite');
    fs.writeFileSync(db, '', { flag: 'wx' });
    fs.writeFileSync(path.join(sandbox, '.aurora-fresh-audit'), 'isolated');
    const local = {
        APP_NAME: 'Aurora Fresh Audit', APP_ENV: 'production', APP_KEY: 'base64:' + randomBytes(32).toString('base64'), APP_DEBUG: 'false', APP_URL: 'http://127.0.0.1',
        APP_LOCALE: 'lt', APP_FALLBACK_LOCALE: 'en', APP_MAINTENANCE_DRIVER: 'file', DB_CONNECTION: 'sqlite', DB_DATABASE: db.replaceAll('\\', '/'), DB_URL: '', DB_FOREIGN_KEYS: 'true',
        CACHE_STORE: 'file', SESSION_DRIVER: 'file', QUEUE_CONNECTION: 'sync', MAIL_MAILER: 'array', LOG_CHANNEL: 'single', FILESYSTEM_DISK: 'local', BROADCAST_CONNECTION: 'log'
    };
    Object.assign(env, local);
    fs.writeFileSync(path.join(sandbox, '.env'), Object.entries(local).map(([k, v]) => `${k}=${JSON.stringify(v)}`).join('\n') + '\n');
    fs.copyFileSync(path.join(root, 'tests/Audit/fresh-install-inspect.php'), path.join(sandbox, 'fresh-install-inspect.php'));
    command('Verify isolated connection before migration', ['fresh-install-inspect.php', 'preflight']);
    command('Fresh migration and seed', ['artisan', 'migrate', '--seed', '--force', '--no-interaction']);
    command('Inspect installed data', ['fresh-install-inspect.php', 'inspect']);
    report.first = JSON.parse(fs.readFileSync(path.join(sandbox, 'fresh-install-inspection.json'), 'utf8'));
    command('Repeat seed', ['artisan', 'db:seed', '--force', '--no-interaction']);
    command('Inspect reseeded data', ['fresh-install-inspect.php', 'inspect']);
    report.second = JSON.parse(fs.readFileSync(path.join(sandbox, 'fresh-install-inspection.json'), 'utf8'));
    report.reseed_unchanged = report.first.snapshot_sha256 === report.second.snapshot_sha256;
    if (!report.reseed_unchanged) throw new Error('Database rows or badge assets changed on reseed.');
    report.passed = true;
    console.log('\nPASS: clean install and repeat seed.');
} catch (error) {
    report.error = error.message || String(error);
    console.error(report.error);
    process.exitCode = 1;
} finally {
    if (sandbox) {
        try { fs.rmSync(sandbox, { recursive: true, force: true, maxRetries: 5, retryDelay: 300 }); }
        catch { console.warn(`Could not remove temporary project: ${sandbox}`); report.retained_temporary_project = sandbox; }
    }
    fs.writeFileSync(target, JSON.stringify(report, null, 2) + '\n');
    console.log(`Report: ${target}`);
}
