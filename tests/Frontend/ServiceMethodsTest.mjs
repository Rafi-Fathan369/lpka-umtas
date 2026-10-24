import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeServiceMethods } from '../../resources/js/service-methods.js';

function fixture(external = false) {
    const internal = Object.assign(new EventTarget(), { checked: !external, value: 'INTERNAL' });
    const outside = Object.assign(new EventTarget(), { checked: external, value: 'EXTERNAL_LINK' });
    const url = { disabled: false, value: 'https://forms.example.test/official' };
    const workflow = { disabled: false };
    const externalPanel = { hidden: false, querySelectorAll: () => [url] };
    const internalPanel = { hidden: false, style: {}, querySelectorAll: () => [workflow] };
    const root = new EventTarget();
    root.querySelectorAll = selector => ({ '[data-service-method]': [internal, outside], '[data-service-external-fields]': [externalPanel], '[data-service-internal-only]': [internalPanel] }[selector] ?? []);
    return { doc: { querySelectorAll: () => [root] }, root, internal, outside, url, workflow, externalPanel, internalPanel };
}

test('method changes show relevant fields, preserve the saved URL and notify the workspace', () => {
    const f = fixture();
    let changes = 0;
    f.root.addEventListener('service-method-changed', () => changes++);
    initializeServiceMethods(f.doc);
    assert.equal(f.externalPanel.hidden, true);
    assert.equal(f.url.disabled, true);
    assert.equal(f.workflow.disabled, false);
    f.internal.checked = false;
    f.outside.checked = true;
    f.outside.dispatchEvent(new Event('change'));
    assert.equal(f.externalPanel.hidden, false);
    assert.equal(f.url.disabled, false);
    assert.equal(f.internalPanel.style.display, 'none');
    assert.equal(f.workflow.disabled, true);
    assert.equal(f.url.value, 'https://forms.example.test/official');
    assert.equal(changes, 1);
    f.internal.checked = true;
    f.outside.checked = false;
    f.internal.dispatchEvent(new Event('change'));
    assert.equal(f.internalPanel.style.display, '');
    assert.equal(f.workflow.disabled, false);
    assert.equal(f.url.disabled, true);
});

test('external initial render and repeated Livewire initialization do not duplicate change handlers', () => {
    const f = fixture(true);
    let changes = 0;
    f.root.addEventListener('service-method-changed', () => changes++);
    initializeServiceMethods(f.doc);
    initializeServiceMethods(f.doc);
    assert.equal(f.externalPanel.hidden, false);
    assert.equal(f.internalPanel.hidden, true);
    f.outside.dispatchEvent(new Event('change'));
    assert.equal(changes, 1);
});
