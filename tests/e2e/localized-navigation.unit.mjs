import { readFile } from 'node:fs/promises';
import assert from 'node:assert/strict';
import test from 'node:test';
const source = await readFile(new URL('../../resources/js/localized-navigation.js', import.meta.url), 'utf8');
const { sameNavigationPage, isHabitsPage } = await import(`data:text/javascript;base64,${Buffer.from(source).toString('base64')}`);
const url = path => new URL(path, 'https://aurora.test');
test('legacy and localized AJAX routes are equivalent within the same tab', () => {
    assert.equal(sameNavigationPage(url('/lt/dashboard'), url('/lt/pradzia?week=2026-12-07')), true);
    assert.equal(sameNavigationPage(url('/lt/progress'), url('/lt/pazanga?period=week')), true);
    assert.equal(sameNavigationPage(url('/lt/plans?tab=habits'), url('/lt/planai/iprociai?week=2026-12-07')), true);
    assert.equal(sameNavigationPage(url('/lt/planai/iprociai'), url('/lt/planai/uzduotys')), false);
    assert.equal(sameNavigationPage(url('/en/plans?tab=tasks'), url('/en/plans?tab=habits')), false);
    assert.equal(sameNavigationPage(url('/lt/pradzia'), url('https://other.example/lt/pradzia')), false);
    assert.equal(isHabitsPage(url('/lt/planai/iprociai')), true);
    assert.equal(isHabitsPage(url('/lt/plans?tab=habits')), true);
    assert.equal(isHabitsPage(url('/en/plans?tab=habits')), true);
    assert.equal(isHabitsPage(url('/lt/planai/tikslai')), false);
});
