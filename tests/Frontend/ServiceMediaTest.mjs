import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeServiceMedia, revealServiceRecords } from '../../resources/js/service-media.js';

class Target {
    handlers = new Map();
    addEventListener(event, fn) { this.handlers.set(event, fn); }
    removeEventListener(event) { this.handlers.delete(event); }
    emit(event, detail = {}) { this.handlers.get(event)?.(detail); }
}

test('service photo editor validates five MB updates crop shade ratio removes preview and cleans object URLs', () => {
    const upload = new Target();
    upload.files = [];
    upload.setCustomValidity = value => { upload.invalid = value; };
    const remove = new Target(); remove.checked = false;
    const controls = [70, 25, 40].map(value => Object.assign(new Target(), { value, nextElementSibling: {} }));
    const image = { style: {}, getAttribute: () => '/saved-photo' };
    const shade = { style: {} }, fallback = {}, message = {}, button = {};
    const frame = { classList: { toggle(name, value) { frame.hero = value; } } };
    const ratios = ['card', 'hero'].map(photoRatio => Object.assign(new Target(), { dataset: { photoRatio }, setAttribute(name, value) { this[name] = value; } }));
    const elements = { '[data-record-photo]': image, '[data-record-shade]': shade, '[data-record-fallback]': fallback,
        '[data-record-photo-message]': message, '[name="photo"]': upload, '[name="remove_photo"]': remove, '[data-photo-submit]': button,
        '[data-service-photo-preview]': frame, '[name="photo_x"]': controls[0], '[name="photo_y"]': controls[1], '[name="photo_shade"]': controls[2] };
    const form = new Target(); form.querySelector = selector => elements[selector]; form.querySelectorAll = () => ratios;
    form.checkValidity = () => !upload.invalid;
    const doc = { querySelector: () => form };
    const revoked = []; let urls = 0;
    const win = { URL: { createObjectURL: () => `blob:${++urls}`, revokeObjectURL: value => revoked.push(value) } };
    initializeServiceMedia(doc, win);
    assert.equal(image.style.objectPosition, '70% 25%');
    assert.match(shade.style.background, /0.4/);
    ratios[1].emit('click'); assert.equal(frame.hero, true); assert.equal(ratios[1]['aria-pressed'], 'true');
    controls[0].value = 10; controls[0].emit('input'); assert.equal(image.style.objectPosition, '10% 25%');
    upload.files = [{ type: 'image/webp', size: 5 * 1024 * 1024 }]; upload.emit('change');
    assert.equal(image.src, 'blob:1'); assert.equal(upload.invalid, '');
    upload.files = [{ type: 'image/png', size: 5 * 1024 * 1024 + 1 }]; upload.emit('change');
    assert.match(upload.invalid, /5 MB/); assert.equal(fallback.hidden, false);
    remove.checked = true; remove.emit('change'); assert.equal(upload.disabled, true); assert.equal(upload.invalid, '');
    remove.checked = false; upload.files = [{ type: 'image/png', size: 100 }]; remove.emit('change');
    form.emit('submit'); assert.equal(button.disabled, true); assert.match(button.textContent, /Menyimpan/);
    initializeServiceMedia({ querySelector: () => null }, {});
    assert.deepEqual(revoked, ['blob:1', 'blob:2']); assert.equal(upload.handlers.size, 0);
});

test('service reveals wait for intersection cancel on reduced motion and leave content visible without support', () => {
    const motion = Object.assign(new Target(), { matches: false });
    let callback, observed = 0, disconnected = 0, cancelled = 0, played = 0;
    const element = { animate(frames, options) { played++; assert.equal(options.duration, 240); return { cancel() { cancelled++; } }; } };
    const win = { matchMedia: () => motion, IntersectionObserver: class {
        constructor(fn) { callback = fn; } observe() { observed++; } unobserve() {} disconnect() { disconnected++; }
    } };
    const doc = { querySelectorAll: () => [element] };
    revealServiceRecords(doc, win); assert.equal(observed, 1); assert.equal(played, 0);
    callback([{ target: element, isIntersecting: false }]); assert.equal(played, 0);
    callback([{ target: element, isIntersecting: true }]); assert.equal(played, 1);
    motion.matches = true; motion.emit('change'); assert.equal(cancelled, 1);
    revealServiceRecords(doc, win); assert.equal(observed, 1); assert.ok(disconnected > 0);
    revealServiceRecords(doc, {}); assert.equal(played, 1);
});
