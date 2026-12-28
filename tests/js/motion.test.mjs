// Unit tests for modules/motioncontrol/assets/motion.js: who wins, and what happens without storage.
// What it does to UIkit components is covered by the browser suite (tests/e2e).
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync } from 'node:fs';
import vm from 'node:vm';

const source = readFileSync(new URL('../../modules/motioncontrol/assets/motion.js', import.meta.url), 'utf8')
  .replace('@stop@', 'slides videos');

function setup({ system = false, stored = null, blocked = false, withText = true } = {}) {
  const store = new Map(stored ? [['yoolab-motion', stored]] : []);
  const attrs = (init = {}) => ({
    ...init,
    getAttribute(k) { return this[k] ?? null; },
    setAttribute(k, v) { this[k] = v; },
    removeAttribute(k) { delete this[k]; },
  });
  const listeners = {};
  const on = (t, fn) => { (listeners[t] ||= []).push(fn); };
  const label = { textContent: '' };
  const button = { ...attrs({ 'data-pause': 'Pause', 'data-play': 'Play' }), querySelector: () => (withText ? label : null) };
  const box = { hidden: true, querySelector: () => button };
  const root = attrs();
  const events = [];
  const mq = { matches: system, addEventListener: (t, fn) => on('system', fn) };
  const guard = (fn) => (...a) => { if (blocked) throw new Error('denied'); return fn(...a); };
  const window = { matchMedia: () => mq, addEventListener: on };
  vm.runInNewContext(source, {
    window, Set, CustomEvent: class { constructor(type, o) { this.type = type; this.detail = o.detail; } },
    localStorage: { getItem: guard((k) => store.get(k) ?? null), setItem: guard((k, v) => store.set(k, v)), removeItem: guard((k) => store.delete(k)) },
    document: { documentElement: root, readyState: 'complete', addEventListener: on, dispatchEvent: (e) => events.push(e.detail.reduced), querySelectorAll: (s) => (s === '[data-motion-toggle]' ? [box] : []) },
  });
  const click = () => listeners.click[0]({ target: { closest: () => button } });
  return { api: window.yoolabMotion, root, box, button, label, store, events, mq, click, fire: (t, e) => listeners[t].forEach((fn) => fn(e)) };
}

test('follows the system until the visitor chooses', () => {
  assert.equal(setup().api.reduced(), false);
  assert.equal(setup({ system: true }).api.reduced(), true);
  assert.equal(setup({ system: true, stored: 'full' }).api.reduced(), false);
  assert.equal(setup({ stored: 'reduced' }).api.reduced(), true);
  assert.equal(setup({ system: true, stored: 'junk' }).api.reduced(), true);
});

test('names on <html> only the kinds the owner lets it stop', () => {
  assert.equal(setup({ system: true }).root['data-motion-still'], 'slides videos');
  assert.equal(setup().root['data-motion-still'], undefined);
  assert.equal(setup().root['data-motion'], 'full');
});

test('the button is revealed, says what a press does, and saves the choice', () => {
  const s = setup();
  assert.equal(s.box.hidden, false);
  assert.equal(s.label.textContent, 'Pause');
  s.click();
  assert.equal(s.label.textContent, 'Play');
  assert.equal(s.store.get('yoolab-motion'), 'reduced');
  s.click();
  assert.equal(s.store.get('yoolab-motion'), 'full');
  assert.deepEqual(s.events, [true, false]);
});

test('an icon-only button gets its label as accessible name', () => {
  const s = setup({ withText: false, system: true });
  assert.equal(s.button['aria-label'], 'Play');
});

test('works for the open page when storage is blocked', () => {
  const s = setup({ blocked: true });
  s.click();
  assert.equal(s.api.reduced(), true);
});

test('set(null) follows the system again; a system change counts only without a choice', () => {
  const s = setup({ stored: 'full' });
  s.mq.matches = true;
  s.fire('system');
  assert.deepEqual(s.events, []);
  s.api.set(null);
  assert.equal(s.api.reduced(), true);
  assert.equal(s.store.has('yoolab-motion'), false);
});

test('a choice made in another tab is applied', () => {
  const s = setup();
  s.store.set('yoolab-motion', 'reduced');
  s.fire('storage', { key: 'yoolab-motion' });
  assert.equal(s.api.reduced(), true);
});
