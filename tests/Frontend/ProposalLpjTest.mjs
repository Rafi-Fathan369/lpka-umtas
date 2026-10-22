import test from 'node:test';
import assert from 'node:assert/strict';
import { deadlineLabel, initializeProposalLpj } from '../../resources/js/proposal-lpj.js';

test('WIB deadline countdown respects the inclusive final second and late uploads', () => {
    const deadline = '2026-10-19T16:59:59Z';
    assert.match(deadlineLabel(deadline, Date.parse('2026-10-17T16:59:59Z')), /2 hari/);
    assert.match(deadlineLabel(deadline, Date.parse(deadline)), /segera kirim/);
    assert.doesNotMatch(deadlineLabel(deadline, Date.parse(deadline) + 999), /Terlambat/);
    assert.match(deadlineLabel(deadline, Date.parse(deadline) + 1000), /Terlambat/);
    assert.equal(deadlineLabel('invalid'), null);
});

test('countdown reinitialization and navigation clean up timers without animation', () => {
    const timers = new Map();
    const callbacks = new Map();
    const node = { dataset: { lpjCountdown: '2000-01-01T00:00:00Z' }, textContent: '' };
    const win = { setInterval(fn) { timers.set(fn, true); return fn; }, clearInterval(fn) { timers.delete(fn); }, addEventListener(k, fn) { callbacks.set(k, fn); }, removeEventListener(k) { callbacks.delete(k); } };
    const doc = { querySelectorAll: () => [node], defaultView: win, addEventListener: win.addEventListener, removeEventListener: win.removeEventListener };
    initializeProposalLpj(doc);
    initializeProposalLpj(doc);
    assert.equal(timers.size, 1);
    assert.match(node.textContent, /Terlambat/);
    callbacks.get('livewire:navigating')();
    assert.equal(timers.size, 0);
    assert.equal(callbacks.size, 0);
});
