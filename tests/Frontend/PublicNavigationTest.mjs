import test from 'node:test';
import assert from 'node:assert/strict';
import { initializePublicNavigation } from '../../resources/js/public-navigation.js';

class Surface {
    dataset = {};
    listeners = new Map();
    children = [];
    open = false;
    addEventListener(type, listener, options = {}) {
        const entries = this.listeners.get(type) ?? [];
        entries.push({ listener, signal: options.signal });
        this.listeners.set(type, entries);
    }
    emit(type, event) {
        for (const { listener, signal } of this.listeners.get(type) ?? []) {
            if (!signal?.aborted) listener(event);
        }
    }
    contains(target) { return this === target || this.children.some(child => child.contains?.(target) || child === target); }
    querySelector() { return this.summary; }
}

function fixture() {
    const doc = new Surface();
    const header = new Surface();
    const mobile = new Surface();
    const menus = [new Surface(), new Surface()];
    menus.forEach(menu => {
        menu.summary = { focus: () => { doc.activeElement = menu.summary; } };
        menu.children = [menu.summary, {}];
    });
    mobile.summary = { focus: () => { doc.activeElement = mobile.summary; } };
    mobile.children = [mobile.summary, ...menus];
    header.children = [mobile, ...menus];
    header.querySelectorAll = () => menus;
    header.querySelector = () => mobile;
    doc.header = header;
    doc.querySelector = () => doc.header;
    return { doc, header, mobile, menus };
}

test('pages without public chrome do not register global listeners', () => {
    const doc = new Surface();
    doc.querySelector = () => null;
    initializePublicNavigation(doc);
    assert.equal(doc.listeners.size, 0);
});

test('initialization is idempotent and opening one dropdown closes its sibling', () => {
    const { doc, header, menus } = fixture();
    initializePublicNavigation(doc);
    initializePublicNavigation(doc);
    menus.forEach(menu => { menu.open = true; });
    header.emit('toggle', { target: menus[1] });
    assert.equal(menus[0].open, false);
    assert.equal(menus[1].open, true);
    assert.equal(doc.listeners.get('click').length, 1);
});

test('inside clicks retain navigation while outside clicks dismiss desktop and mobile', () => {
    const { doc, mobile, menus } = fixture();
    initializePublicNavigation(doc);
    mobile.open = menus[0].open = true;
    doc.emit('click', { target: menus[0].children[1] });
    assert.equal(menus[0].open, true);
    doc.emit('click', { target: {} });
    assert.equal(mobile.open, false);
    assert.equal(menus[0].open, false);
});

test('Escape returns focus to the current dropdown before closing the mobile panel', () => {
    const { doc, mobile, menus } = fixture();
    initializePublicNavigation(doc);
    mobile.open = menus[0].open = true;
    doc.activeElement = menus[0].children[1];
    doc.emit('keydown', { key: 'Escape' });
    assert.equal(menus[0].open, false);
    assert.equal(mobile.open, true);
    assert.equal(doc.activeElement, menus[0].summary);
    doc.emit('keydown', { key: 'Escape' });
    assert.equal(mobile.open, false);
    assert.equal(doc.activeElement, mobile.summary);
});

test('following a nested navigation link closes mobile and dropdown menus', () => {
    const { doc, mobile, menus } = fixture();
    initializePublicNavigation(doc);
    mobile.open = menus[0].open = true;
    const link = menus[0].children[1];
    link.closest = selector => selector === 'a[href]' ? link : null;
    doc.emit('click', { target: link });
    assert.equal(mobile.open, false);
    assert.equal(menus[0].open, false);
});

test('clicking text inside a navigation link also closes the menu', () => {
    const { doc, mobile, menus } = fixture();
    initializePublicNavigation(doc);
    mobile.open = menus[0].open = true;
    const link = menus[0].children[1];
    const text = { closest: () => link };
    menus[0].children.push(text);
    doc.emit('click', { target: text });
    assert.equal(mobile.open, false);
    assert.equal(menus[0].open, false);
});

test('unrelated keys do not change menu state or focus', () => {
    const { doc, menus } = fixture();
    initializePublicNavigation(doc);
    menus[0].open = true;
    doc.activeElement = menus[0].children[1];
    doc.emit('keydown', { key: 'Tab' });
    assert.equal(menus[0].open, true);
    assert.equal(doc.activeElement, menus[0].children[1]);
});

test('replacing the header aborts old document listeners before binding the new header', () => {
    const old = fixture();
    const next = fixture();
    initializePublicNavigation(old.doc);
    old.doc.header = next.header;
    initializePublicNavigation(old.doc);
    old.menus[0].open = next.menus[0].open = true;
    old.doc.emit('click', { target: {} });
    assert.equal(old.menus[0].open, true);
    assert.equal(next.menus[0].open, false);
});

test('returning to an earlier header binds it again after its former listeners were aborted', () => {
    const old = fixture();
    const next = fixture();
    initializePublicNavigation(old.doc);
    old.doc.header = next.header;
    initializePublicNavigation(old.doc);
    old.doc.header = old.header;
    initializePublicNavigation(old.doc);
    old.menus[0].open = next.menus[0].open = true;
    old.doc.emit('click', { target: {} });
    assert.equal(old.menus[0].open, false);
    assert.equal(next.menus[0].open, true);
});
