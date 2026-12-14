import test from 'node:test';
import assert from 'node:assert/strict';
import { initializeAdminNavigation } from '../../resources/js/admin-navigation.js';

class Group extends EventTarget {
    open = false;
    toggle(open) { this.open = open; this.dispatchEvent(new Event('toggle')); }
}
function fixture() {
    const groups = Array.from({ length: 4 }, () => new Group());
    const nav = { querySelectorAll: () => groups };
    const doc = { nav, querySelector() { return this.nav; } };
    return { groups, nav, doc };
}
test('groups start closed and opening one closes the previous category', () => {
    const { groups, doc } = fixture();
    initializeAdminNavigation(doc);
    assert.equal(groups.filter(group => group.open).length, 0);
    groups[0].toggle(true);
    groups[2].toggle(true);
    assert.deepEqual(groups.map(group => group.open), [false, false, true, false]);
    groups[2].toggle(false);
    assert.equal(groups.filter(group => group.open).length, 0);
});
test('Livewire navigation disposes old listeners and initializes the replacement menu', () => {
    const first = fixture(), second = fixture();
    initializeAdminNavigation(first.doc);
    first.doc.nav = second.nav;
    initializeAdminNavigation(first.doc);
    first.groups[0].open = true;
    first.groups[1].toggle(true);
    assert.equal(first.groups[0].open, true); // Old listener was aborted.
    second.groups[0].toggle(true);
    second.groups[1].toggle(true);
    assert.equal(second.groups[0].open, false);
    initializeAdminNavigation(first.doc); // Same page initialization is harmless.
    first.doc.nav = null;
    initializeAdminNavigation(first.doc);
    second.groups[0].open = true;
    second.groups[1].toggle(true);
    assert.equal(second.groups[0].open, true);
});

test('reviewer navigation uses the same single-open behavior without requiring an admin menu', () => {
    const { groups, nav, doc } = fixture();
    doc.querySelector = selector => selector.includes('[data-workspace-navigation]') ? nav : null;
    nav.querySelectorAll = selector => selector.includes('[data-workspace-nav-group]') ? groups : [];
    initializeAdminNavigation(doc);
    groups[0].toggle(true);
    groups[1].toggle(true);
    assert.deepEqual(groups.map(group => group.open), [false, true, false, false]);
});
