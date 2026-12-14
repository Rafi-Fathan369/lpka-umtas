import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeDashboard } from '../../resources/js/dashboard.js';

class Element {
    attrs = new Map();
    dataset = {};
    listeners = new Map();
    children = [];
    queries = new Map();
    connected = true;
    textContent = '';
    addEventListener(type, listener, options = {}) {
        const entries = this.listeners.get(type) ?? [];
        entries.push({ listener, signal: options.signal });
        this.listeners.set(type, entries);
    }
    emit(type, event = {}) {
        for (const { listener, signal } of this.listeners.get(type) ?? []) {
            if (!signal?.aborted) listener(event);
        }
    }
    setAttribute(name, value) { this.attrs.set(name, String(value)); }
    getAttribute(name) { return this.attrs.get(name) ?? null; }
    hasAttribute(name) { return this.attrs.has(name); }
    removeAttribute(name) { this.attrs.delete(name); }
    toggleAttribute(name, force) { if (force) this.setAttribute(name, ''); else this.removeAttribute(name); }
    contains(element) { return this === element || this.children.some(child => child.contains(element)); }
    querySelector(selector) { return this.queries.get(selector) ?? null; }
    querySelectorAll(selector) { return this.queries.get(selector) ?? []; }
    matches(selector) { return selector === 'form[data-confirm-message]' && !!this.dataset.confirmMessage; }
    closest(selector) {
        if (selector === 'a[href]' && this.hasAttribute('href')) return this;
        if (selector === '[inert]' && this.inert) return this;
        return this.parent?.closest(selector) ?? null;
    }
    get isConnected() { return this.connected; }
    getClientRects() { return this.hidden ? [] : [{}]; }
    focus() { this.doc.activeElement = this; }
}

function fixture({ mobile = false, collapsed = true } = {}) {
    const doc = new Element(), root = new Element(), sidebar = new Element();
    const shell = new Element(), workspace = new Element();
    const toggle = new Element(), close = new Element(), main = new Element(), header = new Element();
    const dialog = new Element(), cancel = new Element(), proceed = new Element(), description = new Element();
    const form = new Element(), submitter = new Element(), last = new Element(), linkText = new Element();
    const nodes = [root, shell, workspace, sidebar, toggle, close, main, header, dialog, cancel, proceed, description, form, submitter, last, linkText];
    nodes.forEach(node => { node.doc = doc; });
    root.children = [shell, dialog]; shell.children = [sidebar, workspace]; workspace.children = [header, main]; sidebar.children = [close, last];
    last.setAttribute('href', '/dashboard/layanan'); last.children = [linkText];
    linkText.parent = last; last.parent = close.parent = sidebar;
    header.children = [toggle]; main.children = [form]; form.children = [submitter];
    root.queries.set('[data-flux-sidebar]', sidebar);
    root.queries.set('[data-flux-sidebar-toggle]', toggle);
    root.queries.set('#dashboard-content', main);
    root.queries.set('.dashboard-topbar', header);
    root.queries.set('[data-dashboard-confirmation]', dialog);
    root.queries.set('form[data-confirm-message]', [form]);
    sidebar.queries.set('[data-flux-sidebar-collapse] button', close);
    sidebar.queries.set('a[href], button, input, select, textarea, [tabindex="0"]', [close, last]);
    dialog.queries.set('[data-confirm-cancel]', cancel);
    dialog.queries.set('[data-confirm-proceed]', proceed);
    dialog.queries.set('[data-confirm-description]', description);
    form.dataset.confirmMessage = 'Periksa tindakan ini?';
    form.setAttribute('onsubmit', "return confirm('Periksa tindakan ini?')");
    dialog.open = false;
    dialog.showModal = () => { dialog.open = true; };
    dialog.close = () => { dialog.open = false; };
    doc.root = root;
    doc.querySelector = () => doc.root;
    const observers = [];
    class Observer {
        constructor(callback) { this.callback = callback; observers.push(this); }
        observe() {}
        disconnect() { this.disconnected = true; }
    }
    let toggles = 0;
    doc.defaultView = { MutationObserver: Observer, CustomEvent: class { constructor(type) { this.type = type; } }, confirm: () => false };
    doc.dispatchEvent = event => {
        if (event.type === 'flux-sidebar-toggle') {
            toggles++;
            sidebar.toggleAttribute('data-flux-sidebar-collapsed-mobile', !sidebar.hasAttribute('data-flux-sidebar-collapsed-mobile'));
            observers.forEach(observer => { if (!observer.disconnected) observer.callback(); });
        }
    };
    if (mobile) sidebar.setAttribute('data-flux-sidebar-on-mobile', '');
    if (collapsed) sidebar.setAttribute('data-flux-sidebar-collapsed-mobile', '');
    const submissions = [];
    function submit(original = submitter, target = form) {
        const event = { target, submitter: original, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
        doc.emit('submit', event);
        if (!event.defaultPrevented) submissions.push({ form: target, submitter: original });
        return event;
    }
    form.requestSubmit = original => submit(original);
    const key = (key, shiftKey = false) => {
        const event = { key, shiftKey, defaultPrevented: false, preventDefault() { this.defaultPrevented = true; } };
        doc.emit('keydown', event);
        return event;
    };
    return { doc, root, sidebar, toggle, close, main, header, dialog, cancel, proceed, description, form, submitter, last, linkText, observers, submissions, submit, key, toggles: () => toggles };
}

test('public pages never install dashboard global listeners', () => {
    const doc = new Element(); doc.querySelector = () => null;
    initializeDashboard(doc);
    assert.equal(doc.listeners.size, 0);
});

test('initialization is idempotent and closed mobile navigation is inert', () => {
    const f = fixture({ mobile: true });
    initializeDashboard(f.doc); initializeDashboard(f.doc);
    assert.equal(f.sidebar.inert, true);
    assert.equal(f.main.inert, false);
    assert.equal(f.toggle.getAttribute('aria-expanded'), 'false');
    assert.equal(f.toggle.getAttribute('aria-controls'), 'dashboard-sidebar');
    assert.equal(f.doc.listeners.get('click').length, 1);
});

test('opening Flux drawer moves focus inside, blocks background and Escape closes it', () => {
    const f = fixture({ mobile: true });
    initializeDashboard(f.doc);
    f.doc.dispatchEvent({ type: 'flux-sidebar-toggle' });
    assert.equal(f.doc.activeElement, f.close);
    assert.equal(f.sidebar.inert, false);
    assert.equal(f.main.inert, true);
    assert.equal(f.header.inert, true);
    assert.equal(f.toggle.getAttribute('aria-expanded'), 'true');
    assert.equal(f.key('Escape').defaultPrevented, true);
    assert.equal(f.doc.activeElement, f.toggle);
    assert.equal(f.sidebar.inert, true);
    assert.equal(f.main.inert, false);
});

test('Tab and Shift Tab cycle through visible mobile drawer controls', () => {
    const f = fixture({ mobile: true, collapsed: false });
    initializeDashboard(f.doc);
    f.last.focus();
    assert.equal(f.key('Tab').defaultPrevented, true);
    assert.equal(f.doc.activeElement, f.close);
    assert.equal(f.key('Tab', true).defaultPrevented, true);
    assert.equal(f.doc.activeElement, f.last);
});

test('nested link clicks dismiss mobile navigation while desktop links retain sidebar', () => {
    for (const mobile of [true, false]) {
        const f = fixture({ mobile, collapsed: false }); initializeDashboard(f.doc);
        f.doc.emit('click', { target: f.linkText });
        assert.equal(f.toggles(), mobile ? 1 : 0);
        assert.equal(f.main.inert, false);
    }
});

test('resizing to desktop clears mobile inert state and does not trap keyboard', () => {
    const f = fixture({ mobile: true, collapsed: false }); initializeDashboard(f.doc);
    f.sidebar.removeAttribute('data-flux-sidebar-on-mobile'); f.observers[0].callback();
    assert.equal(f.main.inert, false); assert.equal(f.sidebar.inert, false);
    assert.equal(f.key('Tab').defaultPrevented, false);
});

test('confirmation cancels without submission and restores focus', () => {
    const f = fixture(); initializeDashboard(f.doc);
    assert.equal(f.form.hasAttribute('onsubmit'), false);
    assert.equal(f.submit().defaultPrevented, true);
    assert.equal(f.dialog.open, true); assert.equal(f.doc.activeElement, f.cancel);
    f.cancel.emit('click');
    assert.equal(f.submissions.length, 0); assert.equal(f.dialog.open, false);
    assert.equal(f.doc.activeElement, f.submitter);
});

test('confirming submits once with the exact original button and preserves decision text as text', () => {
    const f = fixture();
    f.form.queries.set('[name="decision"]', { selectedOptions: [{ textContent: 'Tolak <script>payload</script>' }] });
    f.form.setAttribute('data-confirm-danger', '');
    initializeDashboard(f.doc); f.submit();
    assert.equal(f.description.textContent, 'Periksa tindakan ini? Keputusan: Tolak <script>payload</script>.');
    assert.equal(f.proceed.hasAttribute('data-danger'), true);
    f.proceed.emit('click'); f.proceed.emit('click');
    assert.equal(f.submissions.length, 1);
    assert.equal(f.submissions[0].submitter, f.submitter);
    assert.equal(f.dialog.open, false);
});

test('Escape cancels dialog and a later submit asks again', () => {
    const f = fixture(); initializeDashboard(f.doc); f.submit();
    f.dialog.emit('cancel'); f.dialog.close();
    assert.equal(f.submissions.length, 0); assert.equal(f.doc.activeElement, f.submitter);
    f.submit(); assert.equal(f.dialog.open, true);
});

test('distinct workflow decision buttons show the selected action and retain exact posted intent', () => {
    const f = fixture();
    f.submitter.name = 'decision';
    f.submitter.value = 'rejected';
    f.submitter.textContent = 'Tolak pengajuan';
    initializeDashboard(f.doc); f.submit();
    assert.equal(f.description.textContent, 'Periksa tindakan ini? Keputusan: Tolak pengajuan.');
    assert.equal(f.proceed.hasAttribute('data-danger'), true);
    f.proceed.emit('click');
    assert.equal(f.submissions.length, 1);
    assert.equal(f.submissions[0].submitter.value, 'rejected');
});

test('unsupported dialog uses native confirmation and preserves rejection or original submitter', () => {
    for (const confirmed of [false, true]) {
        const f = fixture(); f.dialog.showModal = undefined;
        f.doc.defaultView.confirm = () => confirmed;
        initializeDashboard(f.doc); f.submit();
        assert.equal(f.submissions.length, confirmed ? 1 : 0);
        if (confirmed) assert.equal(f.submissions[0].submitter, f.submitter);
    }
});

test('ordinary forms bypass confirmation and replaced pages dispose listeners and inert state', () => {
    const f = fixture({ mobile: true, collapsed: false }); initializeDashboard(f.doc);
    const ordinary = new Element(); f.main.children.push(ordinary);
    assert.equal(f.submit(null, ordinary).defaultPrevented, false);
    f.doc.root = null; initializeDashboard(f.doc);
    assert.equal(f.main.inert, false); assert.equal(f.header.inert, false);
    assert.equal(f.observers[0].disconnected, true);
    assert.equal(f.form.getAttribute('onsubmit'), "return confirm('Periksa tindakan ini?')");
    assert.equal(f.doc.listeners.get('keydown').filter(entry => !entry.signal.aborted).length, 0);
});

test('mobile drawer locks only its workspace and releases it on close or desktop resize', () => {
    const f = fixture({ mobile: true }); initializeDashboard(f.doc);
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), false);
    f.doc.dispatchEvent({ type: 'flux-sidebar-toggle' });
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), true);
    f.doc.dispatchEvent({ type: 'flux-sidebar-toggle' });
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), false);
    f.doc.dispatchEvent({ type: 'flux-sidebar-toggle' });
    f.sidebar.removeAttribute('data-flux-sidebar-on-mobile'); f.observers[0].callback();
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), false);
});

test('leaving an open mobile workspace clears its body lock and background restrictions', () => {
    const f = fixture({ mobile: true, collapsed: false }); initializeDashboard(f.doc);
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), true);
    f.doc.root = null; initializeDashboard(f.doc);
    assert.equal(f.root.hasAttribute('data-dashboard-drawer-open'), false);
    assert.equal(f.main.inert, false); assert.equal(f.header.inert, false);
});
