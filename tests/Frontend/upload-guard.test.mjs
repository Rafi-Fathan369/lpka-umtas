import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeUploadGuards } from '../../resources/js/upload-guard.js';

test('oversized upload prevents submission in place and a replacement clears the error', () => {
    const listeners = {};
    const formListeners = [];
    const feedback = { textContent: '' };
    let validity = '';
    let prevented = false;
    let focused = false;
    const form = { textValue: 'Keterangan tetap di formulir', addEventListener: (_, callback) => formListeners.push(callback) };
    const input = {
        dataset: { maxFileBytes: String(20 * 1024 * 1024) },
        files: [{ size: 21 * 1024 * 1024 }],
        form,
        getAttribute: () => 'size-error',
        setCustomValidity: message => { validity = message; },
        addEventListener: (event, callback) => { listeners[event] = callback; },
        reportValidity: () => {},
        focus: () => { focused = true; },
    };
    globalThis.document = { querySelectorAll: () => [input], getElementById: () => feedback };
    initializeUploadGuards();
    initializeUploadGuards();
    assert.equal(formListeners.length, 1);
    listeners.change();
    formListeners[0]({ preventDefault: () => { prevented = true; } });
    assert.equal(prevented, true);
    assert.equal(focused, true);
    assert.match(feedback.textContent, /20 MB/);
    assert.notEqual(validity, '');
    assert.equal(form.textValue, 'Keterangan tetap di formulir');
    input.files = [{ size: 20 * 1024 * 1024 }];
    listeners.change();
    assert.equal(validity, '');
    assert.equal(feedback.textContent, '');
    prevented = false;
    formListeners[0]({ preventDefault: () => { prevented = true; } });
    assert.equal(prevented, false);
    delete globalThis.document;
});
