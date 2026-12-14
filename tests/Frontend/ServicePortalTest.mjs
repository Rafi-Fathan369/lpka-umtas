import test from 'node:test';
import assert from 'node:assert/strict';
import { catalogueUrl, initializeServicePortal } from '../../resources/js/service-portal.js';

class Target {
    handlers = new Map();
    addEventListener(type, callback) { this.handlers.set(type, callback); }
    removeEventListener(type, callback) { if (this.handlers.get(type) === callback) this.handlers.delete(type); }
    async emit(type, event = {}) { await this.handlers.get(type)?.(event); await new Promise(resolve => setImmediate(resolve)); }
}

test('catalogue URL keeps literal search and selected division while resetting pagination', () => {
    const form = { action: 'https://lpka.test/layanan', querySelector: () => ({ value: ' Proposal & SK ' }) };
    const url = catalogueUrl(form, { value: 'PMB' }, { location: { href: 'https://lpka.test/layanan?page=3' } });
    assert.equal(url.searchParams.get('q'), 'Proposal & SK');
    assert.equal(url.searchParams.get('bagian'), 'PMB');
    assert.equal(url.searchParams.has('page'), false);
    assert.equal(catalogueUrl(form, { value: '' }, { location: url }).searchParams.has('bagian'), false);
});

function catalogueFixture() {
    const search = { value: 'Proposal' }, submit = { value: '' };
    const buttons = ['', 'PMB', 'KAL'].map(value => ({ value, active: false, classList: { toggle(name, selected) { this.active = selected; } }, setAttribute(name, value) { this[name] = value; } }));
    const form = new Target();
    form.action = 'https://lpka.test/layanan';
    form.querySelector = selector => selector === '[name="q"]' ? search : submit;
    form.querySelectorAll = () => buttons;
    const replacement = { removeAttribute() {} };
    const results = { setAttribute() {}, removeAttribute() {}, replaceWith(value) { this.replacement = value; } };
    const loading = { hidden: true };
    const portal = new Target();
    portal.querySelector = selector => ({ '[data-service-filters]': form, '[data-service-loading]': loading, '[data-service-results]': results })[selector];
    const doc = { querySelector: selector => selector === '[data-service-portal]' ? portal : null };
    const win = new Target();
    win.AbortController = AbortController;
    win.location = { href: form.action, origin: 'https://lpka.test', assign(url) { this.assigned = url; } };
    win.history = { pushState(state, title, url) { this.url = url; } };
    win.DOMParser = class { parseFromString() { return { querySelector: () => replacement }; } };
    win.fetch = async () => ({ ok: true, redirected: false, text: async () => '<html />' });
    return { doc, win, form, results, replacement, loading, buttons, submit, search };
}

test('actual submit refreshes results active filter and history, and cleans listeners on navigation', async () => {
    const f = catalogueFixture();
    initializeServicePortal(f.doc, f.win);
    let prevented = false;
    await f.form.emit('submit', { submitter: { value: 'PMB' }, preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(f.results.replacement, f.replacement);
    assert.equal(f.buttons[1]['aria-pressed'], 'true');
    assert.equal(f.submit.value, 'PMB');
    assert.equal(f.win.history.url.searchParams.get('bagian'), 'PMB');
    assert.equal(f.loading.hidden, true);
    initializeServicePortal({ querySelector: () => null }, {});
    assert.equal(f.form.handlers.size, 0);
    assert.equal(f.win.handlers.size, 0);
});

test('failed fetch falls back to the real GET route rather than displaying stale filtered results', async () => {
    const f = catalogueFixture();
    f.win.fetch = async () => ({ ok: false });
    initializeServicePortal(f.doc, f.win);
    await f.form.emit('submit', { submitter: { value: 'KAL' }, preventDefault() {} });
    assert.equal(new URL(f.win.location.assigned).searchParams.get('bagian'), 'KAL');
    assert.equal(f.loading.hidden, true);
});

test('Enter in search keeps the active division rather than submitting the first Semua filter', async () => {
    const f = catalogueFixture();
    f.submit.value = 'PMB';
    f.form.requestSubmit = submitter => f.form.emit('submit', { submitter, preventDefault() {} });
    initializeServicePortal(f.doc, f.win);
    let prevented = false;
    await f.form.emit('keydown', { key: 'Enter', target: f.search, preventDefault() { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(f.win.history.url.searchParams.get('bagian'), 'PMB');
});

test('CMS preview applies live crop/shade and revokes uploaded object URLs when replaced or left', async () => {
    const controls = [72, 35, 30].map(value => Object.assign(new Target(), { value, nextElementSibling: {} }));
    const upload = Object.assign(new Target(), { files: [] });
    const remove = Object.assign(new Target(), { checked: false });
    const image = { style: {}, getAttribute: () => '/stored.jpg' };
    const fallback = { toggleAttribute(name, hidden) { this.hidden = hidden; } };
    const shade = { style: {} }, message = {};
    const form = { querySelector(selector) {
        return ({ '[name="services_hero_image"]': upload, '[name="remove_services_hero_image"]': remove,
            '[name="services_hero_x"]': controls[0], '[name="services_hero_y"]': controls[1], '[name="services_hero_shade"]': controls[2] })[selector];
    } };
    const preview = { closest: () => form, querySelector(selector) { return ({ '[data-preview-photo]': image, '[data-preview-fallback]': fallback, '[data-preview-shade]': shade, '[data-preview-message]': message })[selector]; } };
    const doc = { querySelector: selector => selector === '[data-service-hero-preview]' ? preview : null };
    const revoked = [];
    let counter = 0;
    const win = { URL: { createObjectURL: () => `blob:${++counter}`, revokeObjectURL: url => revoked.push(url) } };
    initializeServicePortal(doc, win);
    assert.equal(image.style.objectPosition, '72% 35%');
    assert.match(shade.style.background, /0.3/);
    controls[2].value = 65;
    await controls[2].emit('input');
    assert.equal(controls[2].nextElementSibling.textContent, '65%');
    upload.files = [{ type: 'image/png', size: 100 }];
    await upload.emit('change');
    assert.equal(image.src, 'blob:1');
    await upload.emit('change');
    assert.deepEqual(revoked, ['blob:1']);
    remove.checked = true;
    await remove.emit('change');
    assert.equal(image.hidden, true);
    assert.equal(fallback.hidden, false);
    initializeServicePortal({ querySelector: () => null }, {});
    assert.deepEqual(revoked, ['blob:1', 'blob:2', 'blob:3']);
});
