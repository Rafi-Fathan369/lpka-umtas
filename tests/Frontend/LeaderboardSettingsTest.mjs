import test from 'node:test';
import assert from 'node:assert/strict';
import { needsLeaderboardConfirmation, initializeLeaderboardSettings } from '../../resources/js/leaderboard-settings.js';

const initial = { effective_on: '2026-10-23', starts_on: '2026-07-01', ends_on: '2027-06-30', group_method: 'FULL', rules: { FIRST: { NATIONAL: 300 } } };

test('ordinary publication changes and unchanged values do not require repeated approval', () => {
    assert.equal(needsLeaderboardConfirmation(initial, { ...initial, public_publication: true }, true), false);
    assert.equal(needsLeaderboardConfirmation(initial, { ...initial, rules: { FIRST: { NATIONAL: '300' } } }, true), false);
});

test('first activation and changed dates points or group rules require one confirmation', () => {
    assert.equal(needsLeaderboardConfirmation(initial, initial, false), true);
    for (const change of [{ effective_on: '2026-10-24' }, { group_method: 'SPLIT' }, { ends_on: '2027-07-01' }, { rules: { FIRST: { NATIONAL: 350 } } }]) {
        assert.equal(needsLeaderboardConfirmation(initial, { ...initial, ...change }, true), true);
    }
});

function setup(approved = true) {
    const node = () => ({ listeners: {}, dataset: {}, hidden: false, addEventListener(name, handler) { this.listeners[name] = handler; }, setAttribute(key, value) { this[key] = value; } });
    const form = node();
    form.dataset.initialValues = JSON.stringify(initial);
    form.dataset.initialApproved = approved ? '1' : '0';
    const controls = Object.fromEntries(['confirm', 'approved', 'year', 'points-toggle', 'cancel', 'apply', 'saving', 'submit'].map(name => [name, node()]));
    const table = node(); table.hidden = true;
    let focused = 0; table.querySelector = () => ({ focus: () => focused++ }); table.contains = target => target?.inTable === true;
    controls.confirm.open = false; controls.confirm.openings = 0;
    controls.confirm.showModal = () => { controls.confirm.open = true; controls.confirm.openings++; };
    controls.confirm.close = () => { controls.confirm.open = false; };
    controls.approved.value = '0';
    controls.year.dataset.url = 'https://lpka.test/dashboard/prestasi?tab=settings';
    const selectors = new Map(Object.entries(controls).map(([key, value]) => [`[data-leaderboard-${key}]`, value]));
    selectors.set('#leaderboard-point-table', table); selectors.set('[type="submit"]', controls.submit);
    form.querySelector = selector => selectors.get(selector);
    const root = { querySelectorAll: () => [form] };
    const entries = [['effective_on', initial.effective_on], ['group_method', 'FULL'], ['starts_on', initial.starts_on], ['ends_on', initial.ends_on], ['rules[FIRST][NATIONAL]', '300']];
    globalThis.FormData = class extends Map { constructor() { super(entries); } };
    let navigation;
    globalThis.window = { location: { origin: 'https://lpka.test', assign: url => { navigation = url; } } };
    let submits = 0; let prevented = 0;
    const submit = () => form.listeners.submit({ preventDefault() { prevented++; } });
    form.requestSubmit = () => { submits++; submit(); };
    return { root, form, controls, table, entries, submit, state: () => ({ focused, submits, prevented, navigation }) };
}

test('one native modal gates initial activation and an explicit apply submits once', () => {
    const context = setup(false); const { root, controls, submit } = context;
    initializeLeaderboardSettings(root); initializeLeaderboardSettings(root);
    submit(); submit();
    assert.equal(controls.confirm.openings, 1);
    assert.equal(context.state().submits, 0);
    controls.apply.listeners.click();
    assert.equal(context.state().submits, 1);
    assert.equal(controls.confirm.open, false);
    assert.equal(controls.submit.disabled, true);
    assert.equal(controls.saving.hidden, false);
});

test('ordinary save proceeds directly while cancel and later edits cannot reuse an approval', () => {
    const context = setup(); const { root, controls, form, entries, submit } = context;
    initializeLeaderboardSettings(root);
    submit();
    assert.equal(controls.confirm.openings, 0);
    entries[0][1] = '2026-10-24';
    submit(); controls.cancel.listeners.click();
    assert.equal(controls.approved.value, '0');
    assert.equal(context.state().submits, 0);
    controls.approved.value = '1'; form.listeners.input();
    assert.equal(controls.approved.value, '0');
});

test('the point table opens accessibly and invalid hidden fields reveal their table', () => {
    const { root, controls, table, form, state } = setup();
    initializeLeaderboardSettings(root);
    controls['points-toggle'].listeners.click();
    assert.equal(table.hidden, false);
    assert.equal(controls['points-toggle']['aria-expanded'], 'true');
    assert.equal(state().focused, 1);
    controls['points-toggle'].listeners.click();
    form.listeners.invalid({ target: { inTable: true } });
    assert.equal(table.hidden, false);
});

test('selecting an existing year navigates to its form and never writes configuration', () => {
    const { root, controls, state } = setup();
    initializeLeaderboardSettings(root);
    controls.year.value = '12'; controls.year.listeners.change();
    assert.equal(state().navigation.searchParams.get('academic_year_id'), '12');
    assert.equal(state().navigation.searchParams.get('tab'), 'settings');
    assert.equal(state().submits, 0);
});

test('public identity needs consent only on first enablement and opt-out stays simple', () => {
    for (const initialNames of ['0', '1']) {
        const c = setup();
        const input = {};
        const identity = { checked: false, dataset: { initialNames }, addEventListener(type, handler) { this[type] = handler; } };
        const consent = { hidden: false, querySelector: () => input };
        const query = c.form.querySelector;
        c.form.querySelector = selector => selector === '[data-public-identity-toggle]' ? identity : selector === '[data-public-identity-consent]' ? consent : query(selector);
        initializeLeaderboardSettings(c.root);
        assert.equal(consent.hidden, true);
        identity.checked = true; identity.change();
        assert.equal(input.required, initialNames === '0');
        identity.checked = false; identity.change();
        assert.equal(input.required, false);
        assert.equal(consent.hidden, true);
    }
});
