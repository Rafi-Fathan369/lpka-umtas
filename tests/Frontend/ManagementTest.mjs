import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeManagement } from '../../resources/js/management.js';

function fixture({ reduced = false, supported = true } = {}) {
    const callbacks = new Map();
    const animations = [];
    const timers = new Map();
    const observers = [];
    const pendingButton = { attributes: new Map(), setAttribute(k, v) { this.attributes.set(k, v); }, removeAttribute(k) { this.attributes.delete(k); } };
    const form = { method: 'post', attributes: new Map(), setAttribute(k, v) { this.attributes.set(k, v); }, removeAttribute(k) { this.attributes.delete(k); }, querySelectorAll() { return [pendingButton]; } };
    const target = { animate(frames, options) { const animation = { frames, options, cancel() { this.cancelled = true; } }; animations.push(animation); return animation; } };
    const loader = { attributes: new Map([['hidden', '']]), setAttribute(k, v) { this.attributes.set(k, v); }, removeAttribute(k) { this.attributes.delete(k); } };
    const root = { attributes: new Map(), setAttribute(k, v) { this.attributes.set(k, v); }, removeAttribute(k) { this.attributes.delete(k); }, querySelector: () => loader, contains: el => el === form, querySelectorAll(selector) { return selector.startsWith('.av3-metric') ? [target] : []; } };
    class Observer {
        constructor(callback) { this.callback = callback; observers.push(this); }
        observe() {}
        unobserve() { this.unobserved = true; }
        disconnect() { this.disconnected = true; }
    }
    const motion = { matches: reduced, addEventListener(type, callback, { signal }) { this.callback = callback; signal.addEventListener('abort', () => { this.callback = null; }); } };
    const doc = {
        querySelector: () => root,
        addEventListener(type, callback, { signal }) { callbacks.set(type, callback); signal.addEventListener('abort', () => callbacks.delete(type)); },
        defaultView: { matchMedia: () => motion, IntersectionObserver: supported ? Observer : undefined,
            setTimeout(callback) { const id = timers.size + 1; timers.set(id, callback); return id; }, clearTimeout(id) { timers.delete(id); },
            addEventListener(type, callback, { signal }) { callbacks.set(type, callback); signal.addEventListener('abort', () => callbacks.delete(type)); } },
    };
    return { doc, root, loader, form, pendingButton, callbacks, animations, timers, observers, target, motion };
}

test('management entrance animates visible content once and honors reduced motion at runtime', () => {
    const f = fixture();
    initializeManagement(f.doc);
    f.observers[0].callback([{ isIntersecting: false, target: f.target }]);
    assert.equal(f.animations.length, 0);
    f.observers[0].callback([{ isIntersecting: true, target: f.target }]);
    assert.equal(f.animations.length, 1);
    assert.equal(f.observers[0].unobserved, true);
    f.motion.matches = true;
    f.motion.callback();
    assert.equal(f.animations[0].cancelled, true);
});

test('reduced motion and missing observer support leave management content visible', () => {
    for (const options of [{ reduced: true }, { supported: false }]) {
        const f = fixture(options);
        initializeManagement(f.doc);
        f.observers[0]?.callback([{ isIntersecting: true, target: f.target }]);
        assert.equal(f.animations.length, 0);
        assert.equal('hidden' in f.target, false);
        assert.equal('style' in f.target, false);
    }
});

test('cancelled confirmation never marks a form busy and confirmed submit retains its values', () => {
    const f = fixture();
    initializeManagement(f.doc);
    const submit = { target: f.form, submitter: f.pendingButton, defaultPrevented: true, preventDefault() { this.defaultPrevented = true; } };
    f.callbacks.get('submit')(submit);
    assert.equal(f.form.attributes.has('aria-busy'), false);
    submit.defaultPrevented = false;
    f.pendingButton.value = 'approve';
    f.callbacks.get('submit')(submit);
    assert.equal(f.form.attributes.get('aria-busy'), 'true');
    assert.equal(f.pendingButton.value, 'approve');
    assert.equal(f.pendingButton.disabled, undefined);
    f.callbacks.get('submit')(submit);
    assert.equal(submit.defaultPrevented, true);
    f.callbacks.get('pageshow')();
    assert.equal(f.form.attributes.has('aria-busy'), false);
    assert.equal(f.pendingButton.attributes.has('data-management-loading'), false);
});

test('live navigation cleans observers animation timers and pending state without hiding content', () => {
    const f = fixture();
    initializeManagement(f.doc);
    f.callbacks.get('submit')({ target: f.form, submitter: f.pendingButton });
    assert.equal(f.timers.size, 1);
    initializeManagement(f.doc);
    assert.equal(f.observers[0].disconnected, true);
    assert.equal(f.timers.size, 0);
    assert.equal(f.form.attributes.has('aria-busy'), false);
    f.doc.querySelector = () => null;
    initializeManagement(f.doc);
    assert.equal(f.observers[1].disconnected, true);
});

test('navigation skeleton only appears during navigation and clears on the replacement page', () => {
    const f = fixture();
    initializeManagement(f.doc);
    assert.equal(f.loader.attributes.has('hidden'), true);
    f.callbacks.get('livewire:navigating')();
    assert.equal(f.loader.attributes.has('hidden'), false);
    assert.equal(f.root.attributes.get('aria-busy'), 'true');
    initializeManagement(f.doc);
    assert.equal(f.loader.attributes.has('hidden'), true);
    assert.equal(f.root.attributes.has('aria-busy'), false);
    assert.equal(f.timers.size, 0);
});
