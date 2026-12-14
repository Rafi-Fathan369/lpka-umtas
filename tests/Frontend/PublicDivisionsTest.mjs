import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeDivisionReveals, initializeDivisionNavigation } from '../../resources/js/public-divisions.js';

function fixture({ reduced = false, support = true } = {}) {
    const animations = [];
    const target = { animate: () => {
        const animation = { cancelled: false, cancel() { this.cancelled = true; this.oncancel?.(); } };
        animations.push(animation);
        return animation;
    } };
    const motion = {
        matches: reduced, listener: null,
        addEventListener(type, fn) { this.listener = fn; },
        removeEventListener(type, fn) { if (this.listener === fn) this.listener = null; },
    };
    const observers = [];
    class Observer {
        targets = new Set();
        constructor(callback) { this.callback = callback; observers.push(this); }
        observe(el) { this.targets.add(el); }
        unobserve(el) { this.targets.delete(el); }
        disconnect() { this.targets.clear(); this.disconnected = true; }
    }
    const doc = { querySelector: () => ({ querySelectorAll: () => [target] }) };
    const win = { matchMedia: () => motion, IntersectionObserver: support ? Observer : undefined };
    return { doc, win, target, motion, observers, animations };
}

test('section navigation activates the direct achievement anchor and follows hash changes without hiding content', () => {
    const links = ['#division-profile', '#division-services', '#division-achievements', '#division-organizations'].map(href => ({
        attributes: new Map([['href', href]]),
        getAttribute(name) { return this.attributes.get(name); },
        setAttribute(name, value) { this.attributes.set(name, value); },
        removeAttribute(name) { this.attributes.delete(name); },
    }));
    const listeners = new Map();
    const win = { location: { hash: '#division-achievements' }, addEventListener: (name, fn) => listeners.set(name, fn), removeEventListener: (name, fn) => { if (listeners.get(name) === fn) listeners.delete(name); } };
    const doc = { querySelector: () => ({ querySelectorAll: () => links }) };
    initializeDivisionNavigation(doc, win);
    assert.equal(links[2].attributes.get('aria-current'), 'location');
    assert.equal(links[1].attributes.has('aria-current'), false);
    win.location.hash = '#division-services'; listeners.get('hashchange')();
    assert.equal(links[1].attributes.get('aria-current'), 'location');
    assert.equal(links[2].attributes.has('aria-current'), false);
    win.location.hash = ''; listeners.get('hashchange')();
    assert.equal(links[0].attributes.get('aria-current'), 'location');
    initializeDivisionNavigation({ querySelector: () => null }, win);
    assert.equal(listeners.size, 0);
});

test('an active mobile deep link scrolls only the tab strip horizontally', () => {
    const container = { scrollLeft: 0, getBoundingClientRect: () => ({ left: 20, right: 320 }) };
    const link = { parentElement: container, getAttribute: () => '#division-achievements', setAttribute() {}, removeAttribute() {}, getBoundingClientRect: () => ({ left: 290, right: 440 }) };
    const win = { location: { hash: '#division-achievements' }, addEventListener() {}, removeEventListener() {}, scrollTo() { throw new Error('Must not replace the section scroll position'); } };
    initializeDivisionNavigation({ querySelector: () => ({ querySelectorAll: () => [link] }) }, win);
    assert.equal(container.scrollLeft, 132);
    initializeDivisionNavigation({ querySelector: () => null }, win);
});

test('division content needs no observer or animation when reduced motion or browser support prevents it', () => {
    for (const options of [{ reduced: true }, { support: false }]) {
        const f = fixture(options);
        initializeDivisionReveals(f.doc, f.win);
        assert.equal(f.observers.length, 0);
        assert.equal(f.animations.length, 0);
    }
    initializeDivisionReveals({ querySelector: () => null }, {});
});

test('visible sections animate once and live reduced-motion changes cancel ongoing animations', () => {
    const f = fixture();
    initializeDivisionReveals(f.doc, f.win);
    const observer = f.observers[0];
    observer.callback([{ target: f.target, isIntersecting: false }]);
    assert.equal(f.animations.length, 0);
    observer.callback([{ target: f.target, isIntersecting: true }]);
    assert.equal(f.animations.length, 1);
    assert.equal(observer.targets.size, 0);
    f.motion.matches = true;
    f.motion.listener();
    assert.equal(f.animations[0].cancelled, true);
    assert.equal(observer.disconnected, true);
});

test('page navigation disconnects old observers and listeners without affecting visible content', () => {
    const f = fixture();
    initializeDivisionReveals(f.doc, f.win);
    initializeDivisionReveals(f.doc, f.win);
    assert.equal(f.observers[0].disconnected, true);
    initializeDivisionReveals({ querySelector: () => null }, f.win);
    assert.equal(f.observers[1].disconnected, true);
    assert.equal(f.motion.listener, null);
});
