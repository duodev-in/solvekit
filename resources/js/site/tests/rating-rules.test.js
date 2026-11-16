import test from 'node:test';
import assert from 'node:assert/strict';
import { addUsed, COOLDOWN_DAYS, parseUsed, shouldPrompt, THRESHOLD } from '../rating-rules.js';

const DAY = 24 * 60 * 60 * 1000;
const now = Date.UTC(2026, 10, 16);
const three = ['/math/a', '/finance/b', '/health/c'];

test('parseUsed drops malformed values and duplicates', () => {
    assert.deepEqual(parseUsed('not json'), []);
    assert.deepEqual(parseUsed('{"a":1}'), []);
    assert.deepEqual(parseUsed(JSON.stringify(['/math/a', '/math/a', 'javascript:alert(1)', 42, '/finance/b'])), ['/math/a', '/finance/b']);
});

test('addUsed counts a calculator once and keeps the latest last', () => {
    assert.deepEqual(addUsed(['/math/a', '/finance/b'], '/math/a'), ['/finance/b', '/math/a']);
    assert.deepEqual(addUsed(['/math/a'], 'not-a-path'), ['/math/a']);
    assert.equal(addUsed(Array.from({ length: 50 }, (_, i) => `/t/${i}`), '/t/new').length, 50);
});

test('the prompt needs results from enough different calculators', () => {
    assert.equal(THRESHOLD, 3);
    assert.equal(shouldPrompt({ used: three.slice(0, 2), promptedAt: null, now }), false);
    assert.equal(shouldPrompt({ used: three, promptedAt: null, now }), true);
});

test('the prompt waits out the cooldown and never repeats in a session', () => {
    assert.equal(shouldPrompt({ used: three, promptedAt: String(now - 5 * DAY), now }), false);
    assert.equal(shouldPrompt({ used: three, promptedAt: String(now - (COOLDOWN_DAYS + 1) * DAY), now }), true);
    assert.equal(shouldPrompt({ used: three, promptedAt: 'garbage', now }), true);
    assert.equal(shouldPrompt({ used: three, promptedAt: null, now, promptedThisSession: true }), false);
});
