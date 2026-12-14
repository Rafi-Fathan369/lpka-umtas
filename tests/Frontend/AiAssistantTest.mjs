import test from 'node:test';
import assert from 'node:assert/strict';
import { appendAiAnswer, appendAiText, initializeAiAssistant } from '../../resources/js/ai-assistant.js';
import { initializeAiWidget } from '../../resources/js/ai-widget.js';

class Surface {
    children = [];
    listeners = new Map();
    attributes = new Map();
    textContent = '';
    value = '';
    hidden = true;
    constructor(tag = 'div') { this.tag = tag; }
    append(...nodes) { nodes.forEach(node => { node.parent = this; this.children.push(node); }); }
    get childElementCount() { return this.children.length; }
    get firstElementChild() { return this.children[0]; }
    replaceChildren(...nodes) { this.children = []; this.append(...nodes); }
    remove() { this.parent.children = this.parent.children.filter(node => node !== this); }
    addEventListener(name, fn) { const list = this.listeners.get(name) ?? []; list.push(fn); this.listeners.set(name, list); }
    removeEventListener(name, fn) { this.listeners.set(name, (this.listeners.get(name) ?? []).filter(item => item !== fn)); }
    emit(name, data = {}) { return Promise.all((this.listeners.get(name) ?? []).map(fn => fn({ preventDefault() {}, ...data }))); }
    setAttribute(name, value) { this.attributes.set(name, value); }
    getAttribute(name) { return this.attributes.get(name); }
    hasAttribute(name) { return this.attributes.has(name); }
    removeAttribute(name) { this.attributes.delete(name); }
    contains(node) { return this === node || this.children.some(child => child.contains(node)); }
    focus() { this.focused = true; }
    reportValidity() { return true; }
}

function fixture(fetch) {
    const doc = new Surface();
    const workspace = new Surface();
    const form = new Surface();
    const question = new Surface('textarea');
    const submit = new Surface('button');
    const feature = new Surface('select'); feature.value = 'chat';
    const feedback = new Surface();
    const transcript = new Surface();
    const reset = new Surface('button');
    const example = new Surface('button');
    example.textContent = 'Bagaimana revisi dokumen?';
    doc.createElement = tag => new Surface(tag);
    doc.querySelector = () => workspace;
    workspace.querySelector = selector => ({ '[data-ai-form]': form, '[data-ai-feedback]': feedback, '[data-ai-transcript]': transcript, '[data-ai-reset]': reset })[selector];
    workspace.querySelectorAll = () => [example];
    form.querySelector = selector => selector === '[name="question"]' ? question : selector === '[name="feature"]' ? feature : submit;
    form.action = 'https://lpka.test/asisten';
    const win = { fetch, AbortController, FormData: class { fields = new Map(); constructor(form) { this.form = form; } append(key, value) { this.fields.set(key, value.replace(/\r\n?|\n/g, '\r\n')); } }, location: { href: 'https://lpka.test/asisten' } };
    return { doc, win, workspace, form, question, feature, submit, feedback, transcript, reset, example };
}

test('answer rendering uses text nodes and keeps only valid same origin source links', () => {
    const doc = { createElement: tag => new Surface(tag) };
    const transcript = new Surface();
    const payload = '<img src=x onerror=alert(1)>';
    appendAiAnswer(doc, transcript, payload, { status: 'SUCCESS', text: payload, sources: [{ title: payload, url: '/layanan' }, { title: 'Unsafe', url: 'javascript:alert(1)' }, { title: 'Remote', url: 'https://other.test' }, { title: 'Credentials', url: 'https://secret@lpka.test/private' }] }, 'https://lpka.test/asisten');
    assert.equal(transcript.children[0].children[1].textContent, payload);
    assert.equal(transcript.children[1].children[1].textContent, payload);
    const links = transcript.children[1].children.find(node => node.tag === 'details').children.find(node => node.tag === 'ul').children;
    assert.equal(links.length, 1);
    assert.equal(links[0].children[0].href, 'https://lpka.test/layanan');
    assert.equal(links[0].children[0].textContent, payload);
});

test('a local greeting shows the LPKA assistant name without an empty notice or source disclosure', () => {
    const doc = { createElement: tag => new Surface(tag) };
    const transcript = new Surface();
    appendAiAnswer(doc, transcript, 'hallo', { status: 'SUCCESS', kind: 'greeting', text: 'Halo! Saya Asisten LPKA UMTAS. Ada yang bisa saya bantu?', sources: [], notice: '' }, 'https://lpka.test/');
    const answer = transcript.children[1];
    assert.equal(answer.children[0].textContent, 'Asisten LPKA');
    assert.ok(!answer.children.some(node => node.className === 'ai-notice' || node.tag === 'details'));
});

test('asking sends CSRF form data once retains errors and never resends a failed paid request', async () => {
    let calls = 0;
    let resolve;
    const f = fixture((url, options) => { calls++; assert.equal(options.credentials, 'same-origin'); assert.ok(options.body.form); return new Promise(done => { resolve = done; }); });
    initializeAiAssistant(f.doc, f.win);
    f.question.value = 'Bagaimana revisi?';
    const pending = f.form.emit('submit');
    await f.form.emit('submit');
    assert.equal(calls, 1);
    assert.equal(f.submit.disabled, true);
    resolve({ status: 429, ok: false });
    await pending;
    assert.match(f.feedback.textContent, /Batas permintaan/);
    assert.equal(f.question.value, 'Bagaimana revisi?');
    assert.equal(f.transcript.childElementCount, 0);
    assert.equal(f.submit.disabled, false);
    assert.equal(calls, 1);
});

test('successful replies remain on the page and reset clears questions and answers', async () => {
    const f = fixture(async () => ({ ok: true, status: 200, json: async () => ({ status: 'SUCCESS', text: 'Unggah revisi pada pengajuan.', sources: [], notice: 'Verifikasi dengan LPKA.' }) }));
    initializeAiAssistant(f.doc, f.win);
    await f.example.emit('click');
    assert.equal(f.question.value, 'Bagaimana revisi dokumen?');
    await f.form.emit('submit');
    assert.equal(f.transcript.childElementCount, 2);
    assert.equal(f.question.value, '');
    await f.reset.emit('click');
    assert.equal(f.transcript.childElementCount, 0);
});

test('navigation aborts pending requests and reinitialization does not duplicate handlers', async () => {
    let signal;
    let resolve;
    const f = fixture((url, options) => { signal = options.signal; return new Promise(done => { resolve = done; }); });
    initializeAiAssistant(f.doc, f.win);
    initializeAiAssistant(f.doc, f.win);
    assert.equal(f.form.listeners.get('submit').length, 1);
    f.question.value = 'Panduan layanan?';
    const pending = f.form.emit('submit');
    await f.doc.emit('livewire:navigating');
    assert.equal(signal.aborted, true);
    resolve({ ok: true, status: 200, json: async () => ({ text: 'Late reply' }) });
    await pending;
    assert.equal(f.transcript.childElementCount, 0);
});

test('browsers without enhancement retain the ordinary form submission', () => {
    const f = fixture(undefined);
    initializeAiAssistant(f.doc, f.win);
    assert.equal(f.form.listeners.get('submit'), undefined);
    assert.equal(f.reset.hidden, true);
});

function widgetFixture(fetch) {
    const f = fixture(fetch);
    const widget = new Surface();
    widget.dataset = { panelUrl: 'https://lpka.test/asisten/panel' };
    const toggle = new Surface('a');
    const panel = new Surface();
    const close = new Surface('button');
    const expand = new Surface('button');
    const content = new Surface();
    const retry = new Surface();
    const retryButton = new Surface('button');
    const status = new Surface();
    widget.append(toggle, panel);
    panel.append(close, content, retry);
    content.append(status);
    retry.append(retryButton);
    widget.querySelector = selector => ({ '[data-ai-toggle]': toggle, '[data-ai-panel]': panel, '[data-ai-close]': close, '[data-ai-expand]': expand, '[data-ai-panel-content]': content, '[data-ai-panel-retry]': retry, '[data-ai-retry]': retryButton })[selector];
    content.querySelector = selector => selector === '[name="question"]' ? (content.children.includes(f.workspace) ? f.question : null) : status;
    f.doc.querySelector = selector => selector === '[data-ai-widget]' ? widget : content.children.includes(f.workspace) ? f.workspace : null;
    f.win.DOMParser = class { parseFromString() { return { querySelector: () => f.workspace }; } };
    return { ...f, widget, toggle, panel, close, expand, content, retry, retryButton, status };
}

const settle = () => new Promise(resolve => setImmediate(resolve));

test('general chat sends recent context only after successful turns and reset removes it', async () => {
    const requests = [];
    const f = fixture(async (url, options) => { requests.push(options.body); return { ok: true, status: 200, json: async () => ({ status: 'SUCCESS', kind: 'general', text: 'Contoh jadwal belajar.', sources: [] }) }; });
    initializeAiAssistant(f.doc, f.win);
    f.question.value = 'Bantu buat jadwal.'; await f.form.emit('submit');
    assert.equal(f.workspace.hasAttribute('data-has-messages'), true);
    assert.equal(requests[0].fields.size, 0);
    f.question.value = 'Buatkan contoh.'; await f.form.emit('submit');
    assert.equal(requests[1].fields.get('history[0][content]'), 'Bantu buat jadwal.');
    assert.equal(requests[1].fields.get('history[1][role]'), 'assistant');
    await f.reset.emit('click');
    assert.equal(f.workspace.hasAttribute('data-has-messages'), false);
    f.question.value = 'Pertanyaan baru'; await f.form.emit('submit');
    assert.equal(requests[2].fields.size, 0);
});

test('failed responses are excluded from history and long histories remain bounded', async () => {
    const requests = [];
    let count = 0;
    const f = fixture(async (url, options) => { requests.push(options.body); count++; return { ok: true, status: 200, json: async () => ({ status: count === 1 ? 'FAILED' : 'SUCCESS', text: 'x'.repeat(1500), sources: [] }) }; });
    initializeAiAssistant(f.doc, f.win);
    for (let i = 0; i < 7; i++) { f.question.value = `Pertanyaan ${i}`; await f.form.emit('submit'); }
    assert.equal(requests[1].fields.size, 0);
    assert.equal(requests[6].fields.size, 12);
    assert.equal(requests[6].fields.get('history[1][content]').length, 1000);
    assert.equal(f.workspace.hasAttribute('data-answer-pending'), false);
});

test('answer formatting renders readable lists and emphasis without interpreting HTML', () => {
    const doc = { createElement: tag => new Surface(tag) };
    const container = new Surface();
    appendAiText(doc, container, '**Prioritas** belajar\n\n1. Baca `materi`\n2. <img onerror=alert(1)>');
    assert.equal(container.children[0].children[0].tag, 'strong');
    const list = container.children.find(node => node.tag === 'ol');
    assert.equal(list.children.length, 2);
    assert.equal(list.children[1].textContent, '<img onerror=alert(1)>');
    assert.equal(list.children[0].children[1].tag, 'code');
});

test('multiline context fits server character limits after browser FormData newline serialization', async () => {
    const requests = [];
    const f = fixture(async (url, options) => { requests.push(options.body); return { ok: true, status: 200, json: async () => ({ status: 'SUCCESS', text: 'a\n'.repeat(700), sources: [] }) }; });
    initializeAiAssistant(f.doc, f.win);
    f.question.value = 'Pertanyaan pertama'; await f.form.emit('submit');
    f.question.value = 'Lanjutkan'; await f.form.emit('submit');
    const content = requests[1].fields.get('history[1][content]');
    assert.ok(content.includes('\r\n'));
    assert.ok(Array.from(content).length <= 1000);
    assert.ok(!content.endsWith('\r'));
});

test('expand control toggles accessible expanded state without reloading the chat', async () => {
    const f = widgetFixture(async () => ({ ok: true, text: async () => '<section>Form</section>' }));
    initializeAiWidget(f.doc, f.win);
    await f.expand.emit('click');
    assert.equal(f.widget.hasAttribute('data-expanded'), true);
    assert.equal(f.expand.getAttribute('aria-pressed'), 'true');
    await f.expand.emit('click');
    assert.equal(f.widget.hasAttribute('data-expanded'), false);
    assert.equal(f.expand.getAttribute('aria-label'), 'Perbesar percakapan');
});

test('floating chat loads only when opened and reuses the form after close and reopen', async () => {
    let calls = 0;
    const f = widgetFixture(async () => { calls++; return { ok: true, text: async () => '<section>Server form</section>' }; });
    initializeAiWidget(f.doc, f.win);
    assert.equal(calls, 0);
    await f.toggle.emit('click');
    await settle();
    assert.equal(calls, 1);
    assert.equal(f.panel.hidden, false);
    assert.equal(f.toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(f.question.focused, true);
    f.question.value = 'Pertanyaan belum dikirim';
    await f.close.emit('click');
    assert.equal(f.panel.hidden, true);
    assert.equal(f.toggle.focused, true);
    await f.toggle.emit('click');
    assert.equal(calls, 1);
    assert.equal(f.question.value, 'Pertanyaan belum dikirim');
    await f.doc.emit('keydown', { key: 'Escape' });
    assert.equal(f.panel.hidden, true);
});

test('failed panel load keeps a retry path and never submits an AI question', async () => {
    let calls = 0;
    const f = widgetFixture(async () => { calls++; throw new Error('offline'); });
    initializeAiWidget(f.doc, f.win);
    await f.toggle.emit('click');
    await settle();
    assert.equal(f.retry.hidden, false);
    assert.match(f.status.textContent, /belum dapat dimuat/);
    await f.retryButton.emit('click');
    assert.equal(calls, 2);
    assert.equal(f.transcript.childElementCount, 0);
});

test('outside clicks close the panel and page navigation aborts a pending lazy load', async () => {
    let signal;
    let resolve;
    const f = widgetFixture((url, options) => { signal = options.signal; return new Promise(done => { resolve = done; }); });
    initializeAiWidget(f.doc, f.win);
    initializeAiWidget(f.doc, f.win);
    assert.equal(f.toggle.listeners.get('click').length, 1);
    await f.toggle.emit('click');
    await f.doc.emit('click', { target: new Surface() });
    assert.equal(f.panel.hidden, true);
    await f.doc.emit('livewire:navigating');
    assert.equal(signal.aborted, true);
    resolve({ ok: true, text: async () => '<section>Late reply</section>' });
    await settle();
    assert.equal(f.content.children.includes(f.workspace), false);
});

test('changed achievement filters abort stale fragments and load the applied scope with updated fallback links', async () => {
    const requests = [];
    const f = widgetFixture((url, options) => new Promise(resolve => requests.push({ url, signal: options.signal, resolve })));
    f.widget.setAttribute('data-follow-filters', '');
    f.toggle.href = 'https://lpka.test/dashboard/analisis-prestasi?year=2024';
    f.win.location.href = 'https://lpka.test/dashboard/prestasi?tab=analytics&year=2024';
    initializeAiWidget(f.doc, f.win);
    await f.toggle.emit('click');
    assert.match(requests[0].url, /year=2024/);
    f.win.location.href = 'https://lpka.test/dashboard/prestasi?tab=analytics&year=2025';
    await f.doc.emit('achievements:filters-applied');
    assert.equal(requests[0].signal.aborted, true);
    assert.match(requests[1].url, /year=2025/);
    requests[0].resolve({ ok: true, text: async () => '<section>Stale form</section>' });
    await settle();
    assert.equal(f.content.children.includes(f.workspace), false);
    requests[1].resolve({ ok: true, text: async () => '<section>Current form</section>' });
    await settle();
    assert.equal(f.content.children.includes(f.workspace), true);
    assert.match(f.toggle.href, /year=2025/);
});
