import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePublicAchievements } from '../../resources/js/public-achievements.js';

function setup({ reduced = false, response = {}, unavailable = false } = {}) {
    const node = () => ({ listeners: {}, attributes: {}, addEventListener(type, fn) { this.listeners[type] = fn; }, setAttribute(k, v) { this.attributes[k] = v; } });
    const button = node();
    const select = node(); select.name = 'academic_year_id'; select.value = '7';
    const scope = node(); scope.name = 'ranking_scope'; scope.value = 'university';
    const program = node(); program.name = 'study_program'; program.value = ''; program.focus = () => { program.focused = true; };
    const programField = node();
    const form = node();
    form.dataset = {};
    form.action = 'https://lpka.test/bagian/pmb#division-achievements';
    form.querySelector = selector => ({ 'button': button, '[name="ranking_scope"]': scope, '[name="study_program"]': program, '[data-public-achievement-program-field]': programField })[selector] ?? select;
    form.querySelectorAll = () => [select, scope, program];
    form.requestSubmit = () => form.listeners.submit({ preventDefault() {} });
    const section = node();
    section.querySelector = () => form;
    const doc = { current: section, querySelector() { return this.current; } };
    const next = node();
    const focus = [];
    next.querySelector = selector => selector === '[data-public-achievement-filter]' ? null : { focus: options => focus.push(options) };
    const animations = [];
    next.animate = (...args) => animations.push(args);
    section.replaceWith = value => { doc.current = value; };
    const requests = []; const navigation = []; const history = []; const parsed = [];
    const win = {
        location: { origin: 'https://lpka.test', assign: url => navigation.push(url) },
        history: { replaceState: (...args) => history.push(args[2]) },
        matchMedia: () => ({ matches: reduced }),
        DOMParser: class { parseFromString(html) { parsed.push(html); return { querySelector: () => response.missing ? null : next }; } },
        fetch: unavailable ? undefined : async (url, options) => {
            requests.push({ url, options });
            if (response.error) throw new Error('Network error');
            return { ok: !response.failed, text: async () => '<section>new server projection</section>' };
        },
    };
    globalThis.FormData = class extends Map { constructor() { super([['academic_year_id', select.value], ['ranking_scope', scope.value], ...(!program.disabled ? [['study_program', program.value]] : [])]); } };
    const flush = () => new Promise(resolve => setImmediate(resolve));
    return { doc, win, form, section, next, select, scope, program, programField, button, requests, navigation, history, parsed, animations, focus, flush };
}

test('year filtering replaces the complete server projection with no cached response or page-state changes', async () => {
    const c = setup();
    initializePublicAchievements(c.doc, c.win);
    initializePublicAchievements(c.doc, c.win);
    c.select.listeners.change();
    await c.flush();
    assert.equal(c.requests.length, 1);
    const url = new URL(c.requests[0].url);
    assert.equal(url.searchParams.get('academic_year_id'), '7');
    assert.equal(url.searchParams.has('prestasi_page'), false);
    assert.equal(url.hash, '#division-achievements');
    assert.equal(c.requests[0].options.cache, 'no-store');
    assert.equal(c.doc.current, c.next);
    assert.equal(c.focus[0].preventScroll, true);
    assert.equal(c.animations.length, 1);
});

test('pagination uses the authorized public GET URL and respects reduced motion', async () => {
    const c = setup({ reduced: true });
    initializePublicAchievements(c.doc, c.win);
    let prevented = false;
    c.section.listeners.click({ target: { closest: () => ({ href: 'https://lpka.test/bagian/pmb?academic_year_id=7&prestasi_page=2#division-achievements' }) }, preventDefault() { prevented = true; } });
    await c.flush();
    assert.equal(prevented, true);
    assert.equal(new URL(c.requests[0].url).searchParams.get('prestasi_page'), '2');
    assert.equal(c.animations.length, 0);
    assert.equal(c.focus[0].preventScroll, false);
});

test('network errors and missing projections fall back to the working native GET route', async () => {
    for (const response of [{ error: true }, { failed: true }, { missing: true }]) {
        const c = setup({ response });
        initializePublicAchievements(c.doc, c.win);
        c.form.requestSubmit();
        await c.flush();
        assert.equal(c.navigation[0], 'https://lpka.test/bagian/pmb?academic_year_id=7#division-achievements');
        assert.equal(c.doc.current, c.section);
    }
});

test('native form is retained without enhancement APIs and modified link clicks remain native', () => {
    const fallback = setup({ unavailable: true });
    initializePublicAchievements(fallback.doc, fallback.win);
    assert.equal(fallback.form.listeners.submit, undefined);
    const c = setup();
    initializePublicAchievements(c.doc, c.win);
    c.section.listeners.click({ ctrlKey: true, target: { closest: () => ({ href: 'https://lpka.test/bagian/pmb?prestasi_page=2' }) } });
    assert.equal(c.requests.length, 0);
});

test('a stale filter response cannot overwrite the latest chosen academic year', async () => {
    const c = setup();
    const pending = [];
    c.win.fetch = () => new Promise(resolve => pending.push(resolve));
    initializePublicAchievements(c.doc, c.win);
    c.form.requestSubmit(); c.form.requestSubmit();
    pending[1]({ ok: true, text: async () => 'latest' });
    await c.flush();
    pending[0]({ ok: true, text: async () => 'stale' });
    await c.flush();
    assert.deepEqual(c.parsed, ['latest']);
    assert.equal(c.history.length, 1);
});

test('only academic year is serialized even if obsolete scope controls remain in an old document', async () => {
    const c = setup();
    c.scope.value = 'program'; c.program.value = 'Prodi lama';
    initializePublicAchievements(c.doc, c.win);
    c.select.value = '8'; c.select.listeners.change();
    await c.flush();
    const url = new URL(c.requests[0].url);
    assert.equal(url.searchParams.get('academic_year_id'), '8');
    assert.equal(url.searchParams.has('ranking_scope'), false);
    assert.equal(url.searchParams.has('study_program'), false);
    assert.equal(url.searchParams.has('prestasi_page'), false);
});
