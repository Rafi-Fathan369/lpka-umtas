import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePremiumAdmin } from '../../resources/js/premium-admin.js';

class Element extends EventTarget {
    attrs = new Map();
    dataset = {};
    id = '';
    hidden = false;
    textContent = 'Navigation';
    queries = new Map();
    setAttribute(key, value) { this.attrs.set(key, String(value)); }
    hasAttribute(key) { return this.attrs.has(key); }
    toggleAttribute(key, value) { if (value) this.attrs.set(key, ''); else this.attrs.delete(key); }
    querySelector(key) { return this.queries.get(key) ?? null; }
    querySelectorAll(key) { return this.queries.get(key) ?? []; }
    focus() { this.focused = true; }
}
function fixture(reduced = false) {
    const root = new Element(), workspace = new Element(), collapse = new Element(), preference = new Element();
    preference.matches = reduced;
    const animations = [];
    const panels = ['information', 'settings'].map(key => {
        const panel = new Element(); panel.id = key; panel.dataset.premiumPanel = key;
        panel.animate = (frames, options) => {
            const animation = { frames, options, cancel() { this.cancelled = true; } };
            animations.push(animation); return animation;
        };
        return panel;
    });
    const tabs = panels.map(panel => {
        const tab = new Element(); tab.hash = '#'+panel.id; tab.dataset.premiumTab = panel.id; tab.parentElement = new Element(); return tab;
    });
    workspace.queries.set('[data-premium-tab]', tabs);
    workspace.queries.set('[data-premium-panel]', panels);
    root.queries.set('[data-premium-tabs]', [workspace]);
    root.queries.set('[data-premium-panel]', panels);
    root.queries.set('[data-premium-collapse]', collapse);
    root.queries.set('[data-premium-entrance] > *, .v4-workflow-progress', panels);
    const storage = new Map();
    const win = { matchMedia: () => preference, sessionStorage: { getItem: key => storage.get(key), setItem: (key, value) => storage.set(key, value) }, location: { hash: '' }, history: { replaceState(_a, _b, hash) { this.hash = hash; } }, queueMicrotask };
    const doc = { root, defaultView: win, querySelector() { return this.root; } };
    return { root, workspace, panels, tabs, collapse, preference, animations, doc, win };
}
test('tabs actually switch panels and keyboard navigation focuses the selected tab', () => {
    const f = fixture(); initializePremiumAdmin(f.doc);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, true]);
    f.tabs[1].dispatchEvent(new Event('click', { cancelable: true }));
    assert.deepEqual(f.panels.map(panel => panel.hidden), [true, false]);
    assert.equal(f.win.history.hash, '#settings');
    const event = new Event('keydown', { cancelable: true }); event.key = 'Home';
    f.tabs[1].dispatchEvent(event);
    assert.equal(f.tabs[0].focused, true);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, true]);
});
test('empty URL hash never selects an anonymous settings panel', () => {
    const f = fixture();
    const anonymous = new Element(); anonymous.dataset.premiumPanel = 'settings';
    f.panels.push(anonymous);
    initializePremiumAdmin(f.doc);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, true, true]);
    assert.equal(f.tabs[0].attrs.get('aria-selected'), 'true');
});

test('hidden workflow tabs are skipped by old hashes and keyboard navigation', () => {
    const f = fixture();
    f.tabs[1].hidden = true;
    f.win.location.hash = '#settings';
    initializePremiumAdmin(f.doc);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, true]);
    const event = new Event('keydown', { cancelable: true }); event.key = 'ArrowRight';
    f.tabs[0].dispatchEvent(event);
    assert.equal(f.tabs[0].focused, true);
    assert.equal(f.tabs[1].focused, undefined);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, true]);
});
test('opening another service without a hash resets to Information instead of the previous tab', () => {
    const first = fixture(); first.win.location.hash = '#settings';
    initializePremiumAdmin(first.doc);
    assert.deepEqual(first.panels.map(panel => panel.hidden), [true, false]);
    const second = fixture();
    first.doc.root = second.root;
    first.win.location.hash = '';
    initializePremiumAdmin(first.doc);
    assert.deepEqual(second.panels.map(panel => panel.hidden), [false, true]);
    assert.equal(second.tabs[0].attrs.get('aria-selected'), 'true');
});
test('compact sidebar toggles and stale pages dispose listeners and reveal fallback content', () => {
    const f = fixture(); initializePremiumAdmin(f.doc);
    f.collapse.dispatchEvent(new Event('click'));
    assert.equal(f.root.hasAttribute('data-sidebar-compact'), true);
    assert.equal(f.collapse.attrs.get('aria-expanded'), 'false');
    f.doc.root = null; initializePremiumAdmin(f.doc);
    assert.deepEqual(f.panels.map(panel => panel.hidden), [false, false]);
    f.collapse.dispatchEvent(new Event('click'));
    assert.equal(f.root.hasAttribute('data-sidebar-compact'), true);
    assert.ok(f.animations.every(animation => animation.cancelled));
});
test('reduced motion disables entrance and tab animations and preference changes cancel running motion', () => {
    const reduced = fixture(true); initializePremiumAdmin(reduced.doc);
    reduced.tabs[1].dispatchEvent(new Event('click', { cancelable: true }));
    assert.equal(reduced.animations.length, 0);
    const normal = fixture(); initializePremiumAdmin(normal.doc);
    assert.ok(normal.animations.length > 0);
    assert.ok(normal.animations.some(animation => animation.options.delay > 0));
    normal.preference.matches = true;
    normal.preference.dispatchEvent(new Event('change'));
    assert.ok(normal.animations.every(animation => animation.cancelled));
});
