// Read-only source audit. Writes only a new report directory under test-results.
import fs from 'node:fs';
import path from 'node:path';
import crypto from 'node:crypto';

const root = fs.realpathSync(process.cwd());
const readJson = p => JSON.parse(fs.readFileSync(p, 'utf8'));
if (!['artisan', 'composer.lock', 'package-lock.json'].every(p => fs.existsSync(path.join(root, p)))) {
    throw new Error('Run from the Aurora project root after composer and npm install.');
}
const parent = path.join(root, 'test-results');
fs.mkdirSync(parent, { recursive: true });
if (fs.realpathSync(parent) !== parent) throw new Error('test-results must not be a symlink or junction.');
const out = fs.mkdtempSync(path.join(parent, 'aurora-licenses-'));
const normalized = p => p.split(path.sep).join('/');
const within = (base, target) => {
    const relative = path.relative(base, target);
    return relative !== '..' && !relative.startsWith('..' + path.sep) && !path.isAbsolute(relative);
};
const composer = readJson(path.join(root, 'composer.lock'));
const npm = readJson(path.join(root, 'package-lock.json'));
if (!npm.packages || typeof npm.packages !== 'object') throw new Error('Expected npm lockfile version 2 or 3.');
const rows = [];
const isNotice = name => /^(?:licen[cs]es?|copying|notice|copyright|ofl|third[-_ ]party(?:[-_ ](?:notices?|licen[cs]es?))?)(?:[._ -][a-z0-9._ -]+)?$/i.test(name) && !/\.(?:png|jpg|gif|woff2?|ttf|otf|svg|zip|pdf|js|exe|dll)$/i.test(name);
function notices(dir, id) {
    const copied = [];
    if (!fs.existsSync(dir)) return copied;
    const real = fs.realpathSync(dir);
    if (!within(root, real)) return copied;
    // Only top-level notice files and immediate license directories. No package code or fonts.
    const candidates = [];
    for (const entry of fs.readdirSync(real, { withFileTypes: true })) {
        if (entry.isSymbolicLink() || !isNotice(entry.name)) continue;
        const p = path.join(real, entry.name);
        if (entry.isFile()) candidates.push(p);
        else if (entry.isDirectory()) {
            for (const sub of fs.readdirSync(p, { withFileTypes: true })) {
                if (sub.isFile() && !sub.isSymbolicLink()) candidates.push(path.join(p, sub.name));
            }
        }
    }
    for (const source of candidates.sort()) {
        const stat = fs.statSync(source);
        if (stat.size > 2_000_000) continue;
        const bytes = fs.readFileSync(source);
        if (bytes.includes(0)) continue; // never copy binary assets
        const dest = path.join(out, 'notices', id, path.relative(real, source));
        fs.mkdirSync(path.dirname(dest), { recursive: true });
        fs.writeFileSync(dest, bytes);
        copied.push(normalized(path.relative(out, dest)));
    }
    return copied;
}
function add(ecosystem, name, version, licenses, scope, rel) {
    const dir = path.resolve(root, rel);
    if (!within(root, dir)) throw new Error('Invalid package path in lockfile.');
    const installed = fs.existsSync(dir) && within(root, fs.realpathSync(dir));
    let manifest = {};
    const manifestFile = path.join(dir, ecosystem === 'npm' ? 'package.json' : 'composer.json');
    if (installed && fs.existsSync(manifestFile) && within(root, fs.realpathSync(manifestFile))) manifest = readJson(manifestFile);
    const declared = licenses ?? manifest.license ?? null;
    const id = ecosystem + '-' + crypto.createHash('sha256').update(rel).digest('hex').slice(0, 20);
    const files = installed ? notices(dir, id) : [];
    rows.push({ ecosystem, name, version, scope, declaredLicense: declared, installed, installedVersion: manifest.version ?? null, noticeFiles: files, review: !declared ? 'missing-license-metadata' : !installed ? 'not-installed-on-this-platform-or-installation' : !files.length ? 'notice-text-not-found' : 'metadata-and-notice-found' });
}
for (const [scope, list] of [['runtime', composer.packages ?? []], ['development', composer['packages-dev'] ?? []]]) {
    for (const pkg of list) add('composer', pkg.name, pkg.version, pkg.license, scope, 'vendor/' + pkg.name);
}
for (const [rel, pkg] of Object.entries(npm.packages)) {
    if (!rel || !rel.startsWith('node_modules/')) continue;
    const name = pkg.name ?? rel.split('node_modules/').at(-1);
    // dev=true does not mean absent from browser bundles; Vite and Alpine may be devDependencies.
    add('npm', name, pkg.version ?? null, pkg.license, pkg.dev ? 'devDependency-tree (may be bundled)' : 'dependency-tree', rel);
}
const assets = [];
function walk(dir) {
    if (!fs.existsSync(dir) || !within(root, fs.realpathSync(dir))) return;
    for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
        if (entry.isSymbolicLink()) continue;
        const p = path.join(dir, entry.name);
        if (entry.isDirectory()) {
            if (!['storage', 'build', 'node_modules', 'vendor'].includes(entry.name)) walk(p);
        } else if (entry.isFile() && /\.(?:png|jpe?g|webp|gif|svg|avif|ico|woff2?|ttf|otf)$/i.test(entry.name)) {
            const rel = normalized(path.relative(root, p));
            assets.push({ path: rel, bytes: fs.statSync(p).size, sha256: crypto.createHash('sha256').update(fs.readFileSync(p)).digest('hex'), originHint: /unsplash/i.test(rel) ? 'Unsplash filename hint only' : null, rightsStatus: 'manual-review-required' });
        }
    }
}
for (const dir of ['public', 'resources']) walk(path.join(root, dir));
rows.sort((a, b) => (a.ecosystem + ':' + a.name).localeCompare(b.ecosystem + ':' + b.name));
assets.sort((a, b) => a.path.localeCompare(b.path));
fs.writeFileSync(path.join(out, 'dependencies.json'), JSON.stringify(rows, null, 2));
fs.writeFileSync(path.join(out, 'assets.json'), JSON.stringify(assets, null, 2));
const groups = { composer: rows.filter(r => r.ecosystem === 'composer'), npm: rows.filter(r => r.ecosystem === 'npm') };
const esc = v => String(v ?? '').replaceAll('|', '\\|').replace(/[\r\n]/g, ' ');
const lines = ['# Aurora third-party license inventory', '', `Generated: ${new Date().toISOString()}`, '', 'This is a local metadata and notice inventory, not a legal clearance or a list of exactly what ships in a production build. Development dependencies can be bundled. Missing notices, alternative license terms, embedded third-party material, actual build output and image rights require review. No source assets or user uploads are copied.', '', '## Dependencies', '', '| Ecosystem | Package | Locked version | Declared license(s) | Scope | Notice files | Review |', '|---|---|---|---|---|---:|---|'];
for (const r of rows) lines.push('| ' + [r.ecosystem, r.name, r.version, Array.isArray(r.declaredLicense) ? r.declaredLicense.join(', ') : typeof r.declaredLicense === 'object' ? JSON.stringify(r.declaredLicense) : r.declaredLicense ?? 'UNKNOWN', r.scope, r.noticeFiles.length, r.review].map(esc).join(' | ') + ' |');
lines.push('', '## Static asset rights review', '', 'See assets.json. Filenames are not evidence of permission. Record author/provider, original URL or creation record, license/version, acquisition date and any restrictions separately. User-uploaded files in storage are intentionally excluded.', '', '## Follow-up', '', '- Preserve exact copyright, license and NOTICE files for distributed dependencies.', '- Verify the original Lucide/Feather notices independently of the PHP wrapper license.', '- Confirm stock photo source and rights, generated artwork provenance and the project’s own licensing choice.', '- Re-run after dependency changes and review the production bundle.');
fs.writeFileSync(path.join(out, 'inventory.md'), lines.join('\n') + '\n');
console.log(`Composer: ${groups.composer?.length ?? 0} locked packages`);
console.log(`npm: ${groups.npm?.length ?? 0} locked packages`);
console.log(`Installed packages without collected notices: ${rows.filter(r => r.installed && !r.noticeFiles.length).length}`);
console.log(`Packages without license metadata: ${rows.filter(r => !r.declaredLicense).length}`);
console.log(`Static assets requiring provenance review: ${assets.length}`);
console.log(`Report: ${normalized(path.relative(root, out))}`);
