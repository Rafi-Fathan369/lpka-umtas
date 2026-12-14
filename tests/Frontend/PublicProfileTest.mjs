import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePublicProfile, profileFocalPosition } from '../../resources/js/public-profile.js';

class Target {
    handlers = new Map();
    addEventListener(name, fn) { this.handlers.set(name, fn); }
    removeEventListener(name) { this.handlers.delete(name); }
    emit(name, event = {}) { this.handlers.get(name)?.(event); }
}

test('portrait and banner preview crop clamps unsafe values and uses relative percentages', () => {
    assert.equal(profileFocalPosition(25, 80), '25% 80%');
    assert.equal(profileFocalPosition(-10, 120), '0% 100%');
    assert.equal(profileFocalPosition('invalid', Infinity), '50% 50%');
});

test('photo editor previews upload crop removal validates four MB and releases object URLs across navigation', () => {
    const upload = Object.assign(new Target(), { files: [], setCustomValidity(value) { this.invalid = value; } });
    const remove = Object.assign(new Target(), { checked: false });
    const controls = [20, 60].map(value => Object.assign(new Target(), { value, nextElementSibling: { tagName: 'OUTPUT' } }));
    const photo = { getAttribute: () => '/saved', style: {} }, fallback = {}, message = {};
    const elements = { '[data-profile-photo]': photo, '[data-profile-photo-fallback]': fallback, '[data-profile-photo-message]': message };
    const fields = { '[name="photo"]': upload, '[name="remove_photo"]': remove, '[name="photo_x"]': controls[0], '[name="photo_y"]': controls[1] };
    const editor = { dataset: { photoField: 'photo', photoPrefix: 'photo' }, closest: () => ({ querySelector: key => fields[key] }), querySelector: key => elements[key] };
    const doc = { querySelector: key => key === '[data-profile-photo-editor]' ? editor : null };
    let urls = 0; const revoked = [];
    const win = { URL: { createObjectURL: () => `blob:${++urls}`, revokeObjectURL: value => revoked.push(value) } };
    initializePublicProfile(doc, win);
    assert.equal(photo.style.objectPosition, '20% 60%'); assert.equal(photo.hidden, false);
    controls[0].value = 40; controls[0].emit('input'); assert.equal(photo.style.objectPosition, '40% 60%');
    upload.files = [{ type: 'image/png', size: 4 * 1024 * 1024 }]; upload.emit('change');
    assert.equal(photo.src, 'blob:1'); assert.equal(upload.invalid, '');
    upload.files = [{ type: 'image/png', size: 4 * 1024 * 1024 + 1 }]; upload.emit('change');
    assert.match(upload.invalid, /4 MB/); assert.equal(photo.hidden, true);
    upload.files = [{ type: 'text/html', size: 50 }]; upload.emit('change'); assert.match(upload.invalid, /4 MB/);
    remove.checked = true; remove.emit('change'); assert.equal(upload.invalid, ''); assert.equal(fallback.hidden, false);
    upload.files = [{ type: 'image/webp', size: 500 }]; remove.checked = false; upload.emit('change'); assert.equal(photo.src, 'blob:2');
    initializePublicProfile({ querySelector: () => null }, {});
    assert.deepEqual(revoked, ['blob:1', 'blob:2']); assert.equal(upload.handlers.size, 0);
});

test('scroll reveals leave content visible cancel on reduced motion and do not replay after navigation', () => {
    let callback, observed = 0, played = 0, cancelled = 0;
    const motion = Object.assign(new Target(), { matches: false });
    const element = { animate(frames, options) { played++; assert.equal(options.duration, 220); return { cancel() { cancelled++; } }; } };
    const page = { querySelectorAll: key => key === '[data-profile-reveal]' ? [element] : [] };
    const doc = { querySelector: key => key === '[data-profile-page]' ? page : null };
    const win = { matchMedia: () => motion, IntersectionObserver: class {
        constructor(fn) { callback = fn; } observe() { observed++; } unobserve() {} disconnect() {}
    } };
    initializePublicProfile(doc, win); assert.equal(observed, 1); assert.equal(played, 0);
    callback([{ target: element, isIntersecting: false }]); assert.equal(played, 0);
    callback([{ target: element, isIntersecting: true }]); assert.equal(played, 1);
    motion.matches = true; motion.emit('change'); assert.equal(cancelled, 1);
    initializePublicProfile(doc, win); assert.equal(observed, 1);
    initializePublicProfile(doc, {}); assert.equal(played, 1);
});

test('hover disclosure works only for a fine mouse pointer and preserves native click keyboard and touch control', () => {
    const summary = new Target();
    const details = { open: false, querySelector: () => summary };
    const member = Object.assign(new Target(), { querySelector: () => details, contains: target => target === summary });
    const page = { querySelectorAll: key => key === '[data-profile-member]' ? [member] : [] };
    const doc = { activeElement: null, querySelector: key => key === '[data-profile-page]' ? page : null };
    initializePublicProfile(doc, { matchMedia: query => ({ matches: query.includes('hover') }) });
    member.emit('pointerenter', { pointerType: 'touch' }); assert.equal(details.open, false);
    member.emit('pointerenter', { pointerType: 'mouse' }); assert.equal(details.open, true);
    member.emit('pointerleave'); assert.equal(details.open, false);
    member.emit('pointerenter', { pointerType: 'mouse' }); doc.activeElement = summary;
    member.emit('pointerleave'); assert.equal(details.open, true);
    details.open = false; doc.activeElement = null;
    member.emit('pointerenter', { pointerType: 'mouse' }); summary.emit('click');
    member.emit('pointerleave'); assert.equal(details.open, true);
    initializePublicProfile({ querySelector: () => null }, {}); assert.equal(member.handlers.size, 0);
});
