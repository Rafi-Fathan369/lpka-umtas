import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeHomeGreeting } from '../../resources/js/home-greeting.js';

function greetingFixture({ reducedMotion = false, observerSupport = true, animationSupport = true } = {}) {
    const motion = new EventTarget();
    motion.matches = reducedMotion;
    const animations = [];
    const targets = ['eyebrow', 'line', 'heading', 'identity', 'statement', 'action', 'portrait'].map(kind => ({
        dataset: { greetingReveal: kind },
        ...(animationSupport ? {
            animate() {
                const animation = { cancelled: false, cancel() { this.cancelled = true; this.oncancel?.(); } };
                animations.push(animation);
                return animation;
            },
        } : {}),
    }));
    const section = { querySelectorAll: () => targets };
    const observers = [];
    class Observer {
        constructor(callback) { this.callback = callback; this.connected = true; observers.push(this); }
        observe() {}
        disconnect() { this.connected = false; }
        enter(isIntersecting = true) { if (this.connected) this.callback([{ isIntersecting }]); }
    }
    return {
        doc: { querySelector: () => section },
        win: { matchMedia: () => motion, ...(observerSupport ? { IntersectionObserver: Observer } : {}) },
        motion, observers, animations,
    };
}

test('greeting animates once on entering the viewport and does not replay on scrolling back', () => {
    const fixture = greetingFixture();
    initializeHomeGreeting(fixture.doc, fixture.win);
    fixture.observers[0].enter(false);
    assert.equal(fixture.animations.length, 0);
    fixture.observers[0].enter();
    assert.ok(fixture.animations.length > 0);
    const count = fixture.animations.length;
    fixture.observers[0].enter();
    assert.equal(fixture.animations.length, count);
});

test('reduced motion disables entrance effects and cancels effects already running', () => {
    const reduced = greetingFixture({ reducedMotion: true });
    initializeHomeGreeting(reduced.doc, reduced.win);
    assert.equal(reduced.observers.length, 0);
    assert.equal(reduced.animations.length, 0);

    const fixture = greetingFixture();
    initializeHomeGreeting(fixture.doc, fixture.win);
    fixture.observers[0].enter();
    fixture.motion.matches = true;
    fixture.motion.dispatchEvent(new Event('change'));
    assert.ok(fixture.animations.every(animation => animation.cancelled));
});

test('Livewire navigation releases the previous observer and running animations', () => {
    const first = greetingFixture();
    initializeHomeGreeting(first.doc, first.win);
    first.observers[0].enter();
    const second = greetingFixture();
    initializeHomeGreeting(second.doc, second.win);
    assert.equal(first.observers[0].connected, false);
    assert.ok(first.animations.every(animation => animation.cancelled));
    second.observers[0].enter();
    assert.ok(second.animations.length > 0);
    first.motion.matches = true;
    first.motion.dispatchEvent(new Event('change'));
    assert.ok(second.animations.every(animation => !animation.cancelled));

    initializeHomeGreeting({ querySelector: () => null }, second.win);
    assert.ok(second.animations.every(animation => animation.cancelled));
});

test('browsers without optional animation APIs keep the greeting usable', () => {
    const noObserver = greetingFixture({ observerSupport: false });
    assert.doesNotThrow(() => initializeHomeGreeting(noObserver.doc, noObserver.win));
    const noAnimation = greetingFixture({ animationSupport: false });
    initializeHomeGreeting(noAnimation.doc, noAnimation.win);
    assert.doesNotThrow(() => noAnimation.observers[0].enter());
    assert.equal(noAnimation.animations.length, 0);
});
