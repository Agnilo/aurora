import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import test from 'node:test';

// Stub only the JSON markup import so the production routing can run in Node
// without Vite. No routing logic is copied into the test.
const raw = await readFile(new URL('../../resources/js/admin-skeletons.js', import.meta.url), 'utf8');
const source = raw.replace(/^import adminSkeletonMarkup from ['"][^'"]+['"];?\s*$/m, 'const adminSkeletonMarkup = {};');
const { adminSkeletonKind } = await import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`);
const base = new URL('https://aurora.test/lt/admin');

test('localized admin navigation keeps its skeletons', () => {
    const map = { administravimas: 'admin', zaidybinimas: 'gamification', lygiai: 'levels', redaguoti: 'edit', vertimai: 'translations' };
    const localizedBase = new URL('https://aurora.test/lt/administravimas');
    assert.equal(adminSkeletonKind(new URL(localizedBase.href + '/zaidybinimas/lygiai'), localizedBase, map), 'game-levels');
    assert.equal(adminSkeletonKind(new URL(localizedBase.href + '/zaidybinimas/lygiai/1/redaguoti'), localizedBase, map), 'form');
    assert.equal(adminSkeletonKind(new URL(localizedBase.href + '/vertimai'), localizedBase, map), 'list-translations');
});
const kind = path => adminSkeletonKind(new URL(`${base.href}/gamification/${path}`), base);

test('all reward create and edit pages have a form skeleton', () => {
    for (const path of [
        'levels/create', 'levels/1/edit', 'xp-rules/5/edit', 'xp-rules/bonus/6/edit',
        'coin-rewards/task_completed/edit', 'coin-rewards/habit_completed/edit',
        'coin-rewards/milestone_completed/edit', 'coin-rewards/goal_completed/edit',
        'streak-rewards/create', 'streak-rewards/1/edit', 'badges/create', 'badges/1/edit',
        'badge-categories/create', 'badge-categories/1/edit',
    ]) assert.equal(kind(path), 'form', path);
});
test('gamification indexes and special mascot editors keep their existing skeletons', () => {
    for (const [path, expected] of [
        ['levels', 'game-levels'], ['xp-rules', 'game-xp-rules'],
        ['coin-rewards', 'game-coin-rewards'], ['streak-rewards', 'game-streak-rewards'],
        ['badges', 'game-badges'], ['badge-categories', 'list-badge-categories'],
        ['mascot-items', 'game-mascot-items'], ['mascot-items/create', 'mascot-editor'],
        ['mascot-items/1/edit', 'mascot-editor'], ['mascot-items/defaults', 'mascot-defaults'],
    ]) assert.equal(kind(path), expected, path);
});
