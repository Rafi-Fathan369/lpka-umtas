import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeAchievements, uploadFitsBudget } from '../../resources/js/achievements.js';

class Element {
    dataset = {};
    listeners = new Map();
    queries = new Map();
    attributes = new Map();
    hidden = false;
    textContent = '';
    isConnected = true;
    style = {};
    classList = { toggle() {} };
    addEventListener(name, callback) { this.listeners.set(name, callback); }
    querySelector(selector) { return this.queries.get(selector) ?? null; }
    querySelectorAll(selector) { return this.queries.get(selector) ?? []; }
    setAttribute(key, value) { this.attributes.set(key, value); }
    removeAttribute(key) { this.attributes.delete(key); }
}

function setup({ reduced = true, form = false } = {}) {
    const root = new Element();
    const number = new Element(); number.dataset.achCount = '7'; number.textContent = '7';
    root.queries.set('[data-ach-count]', [number]);
    globalThis.window = { matchMedia: () => ({ matches: reduced }) };
    globalThis.document = { querySelectorAll: () => [root] };
    const frames = [];
    globalThis.requestAnimationFrame = callback => { frames.push(callback); return frames.length; };
    globalThis.cancelAnimationFrame = () => {};
    const controls = {};
    if (form) {
        const node = new Element();
        const stages = Array.from({ length: 4 }, () => new Element());
        const tabs = Array.from({ length: 4 }, () => new Element());
        node.queries.set('[data-ach-stage]', stages); node.queries.set('[data-ach-step]', tabs);
        for (const name of ['back', 'next', 'save', 'step-label', 'progress', 'add-member', 'add-adviser']) {
            controls[name] = new Element(); node.queries.set(`[data-ach-${name}]`, controls[name]);
        }
        root.queries.set('[data-ach-form]', node);
        controls.form = node; controls.stages = stages; controls.tabs = tabs;
    }
    return { root, number, frames, controls };
}

test('reduced motion keeps the final database number visible and schedules no animation', () => {
    const { number, frames } = setup();
    initializeAchievements();
    assert.equal(number.textContent, '7');
    assert.equal(frames.length, 0);
});

test('the number counter animates to the exact final count and repeated initialization does not duplicate work', () => {
    const { root, number, frames } = setup({ reduced: false });
    initializeAchievements(); initializeAchievements();
    assert.equal(frames.length, 1);
    frames[0](performance.now() + 1000);
    assert.equal(number.textContent, '7');
    assert.equal(root.dataset.ready, 'true');
});

test('a restored navigation clone initializes even if its cached HTML contains the old ready marker', () => {
    const { root, controls } = setup({ form: true });
    root.dataset.ready = 'true';
    initializeAchievements();
    assert.equal(controls.stages[0].hidden, false);
    assert.equal(typeof controls.next.listeners.get('click'), 'function');
});

test('stepper advances back and forth without replacing fields and reveals the save button only in the last step', () => {
    const { controls } = setup({ form: true });
    initializeAchievements();
    assert.equal(controls.stages[0].hidden, false);
    assert.equal(controls.save.hidden, true);
    controls.next.listeners.get('click')();
    assert.equal(controls.stages[0].hidden, true);
    assert.equal(controls.stages[1].hidden, false);
    controls.tabs[3].listeners.get('click')();
    assert.equal(controls.save.hidden, false);
    assert.equal(controls.next.hidden, true);
    controls.back.listeners.get('click')();
    assert.equal(controls.stages[2].hidden, false);
    assert.equal(controls.save.hidden, true);
});

test('invalid fields in hidden stages reveal their actual stage before browser validation', () => {
    const { controls } = setup({ form: true });
    initializeAchievements();
    controls.form.listeners.get('invalid')({ target: { closest: () => controls.stages[2] } });
    assert.equal(controls.stages[2].hidden, false);
    assert.equal(controls['step-label'].textContent, '3 dari 4');
});

test('validation keeps the first invalid stage visible when several stages fail in the same submission', async () => {
    const { controls } = setup({ form: true });
    initializeAchievements();
    const invalid = controls.form.listeners.get('invalid');
    invalid({ target: { closest: () => controls.stages[0] } });
    invalid({ target: { closest: () => controls.stages[2] } });
    assert.equal(controls.stages[0].hidden, false);
    assert.equal(controls.stages[2].hidden, true);
    await Promise.resolve();
    invalid({ target: { closest: () => controls.stages[2] } });
    assert.equal(controls.stages[2].hidden, false);
});

test('leaving a step with invalid required fields stays in place and calls native validity feedback', () => {
    const { controls } = setup({ form: true });
    let reported = false;
    controls.stages[0].queries.set('input,select,textarea', [{ checkValidity: () => false, reportValidity: () => { reported = true; } }]);
    initializeAchievements();
    controls.next.listeners.get('click')();
    assert.equal(reported, true);
    assert.equal(controls.stages[0].hidden, false);
});

test('the upload budget protects input from PHP multipart size rejection and supports an unlimited server setting', () => {
    const mb = 1024 * 1024;
    assert.equal(uploadFitsBudget([7 * mb, 8 * mb], 3000, 20 * mb), true);
    assert.equal(uploadFitsBudget([10 * mb, 10 * mb], 3000, 20 * mb), false);
    assert.equal(uploadFitsBudget([20 * mb], 0, 20 * mb), false);
    assert.equal(uploadFitsBudget([20 * mb], 3000, 0), true);
});

test('pagination requests the authorized filtered page and replaces only the result panel', async () => {
    const { root } = setup();
    const filters = new Element(), results = new Element(), loading = new Element();
    filters.action = 'http://localhost:8000/dashboard/prestasi';
    root.queries.set('[data-ach-filters]', filters);
    root.queries.set('[data-ach-results]', results);
    root.queries.set('[data-ach-loading]', loading);
    let requested, replaced;
    globalThis.fetch = async (url, options) => { requested = { url, options }; return { ok: true, json: async () => ({ html: '<section>filtered records</section>' }) }; };
    globalThis.history = { replaceState: (_state, _unused, url) => { replaced = url; } };
    initializeAchievements();
    const href = filters.action + '?tab=analytics&status=VERIFIED&page=2';
    let prevented = false;
    results.listeners.get('click')({ target: { closest: () => ({ href }) }, preventDefault: () => { prevented = true; } });
    await new Promise(resolve => setImmediate(resolve));
    assert.equal(prevented, true);
    assert.equal(requested.url, href);
    assert.equal(requested.options.credentials, 'same-origin');
    assert.equal(results.innerHTML, '<section>filtered records</section>');
    assert.equal(replaced, href);
    assert.equal(loading.hidden, true);
    assert.equal(results.attributes.has('aria-busy'), false);
});

test('copy buttons copy the selected text and acknowledge success only after the clipboard resolves', async () => {
    const { root } = setup();
    let copied;
    Object.defineProperty(globalThis, 'navigator', { configurable: true, value: { clipboard: { writeText: async text => { copied = text; } } } });
    const status = new Element(), details = new Element(), button = new Element();
    details.queries.set('[role="status"]', status);
    button.dataset.achCopy = '0001\n0002';
    button.closest = () => details;
    initializeAchievements();
    await root.listeners.get('click')({ target: { closest: () => button } });
    assert.equal(copied, '0001\n0002');
    assert.equal(status.textContent, 'Data tersalin.');
});
