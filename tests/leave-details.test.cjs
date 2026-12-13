const { test } = require('node:test');
const assert = require('node:assert/strict');
const fs = require('node:fs');
const vm = require('node:vm');

function setup() {
    const handlers = {}, dialogHandlers = {};
    const badge = { textContent: 'oczekujące', dataset: {}, classList: { remove() {}, add() {} } };
    const content = { querySelector: () => badge };
    const trigger = { focus() { this.focused = true; } };
    const row = { querySelector(selector) {
        if (selector === '[data-leave-details]') return { content: { cloneNode: () => content } };
        if (selector === '[data-open-leave]') return trigger;
        return { textContent: row.status };
    }, status: 'oczekujące' };
    const dialog = {
        open: false, scrollTop: 200,
        addEventListener(name, fn) { dialogHandlers[name] = fn; },
        querySelector() { return { replaceChildren(value) { dialog.content = value; } }; },
        showModal() { this.open = true; },
        close() { this.open = false; dialogHandlers.close(); },
        getBoundingClientRect: () => ({ left: 20, right: 700, top: 20, bottom: 700 }),
    };
    const window = { selection: '', getSelection() { return this.selection; } };
    const document = { getElementById: () => dialog, addEventListener(name, fn) { handlers[name] = fn; } };
    const source = fs.readFileSync('resources/views/components/leave/details-modal.blade.php', 'utf8').match(/<script>([\s\S]*?)<\/script>/)[1];
    vm.runInNewContext(source, { window, document });
    const click = (kind = 'button') => handlers.click({ target: { closest(selector) {
        if (selector === '[data-leave-record]') return row;
        if (selector === '[data-open-leave]') return kind === 'button' ? trigger : null;
        return kind === 'row' ? null : {};
    } } });
    return { badge, row, dialog, dialogHandlers, trigger, window, click };
}

test('opening uses the current status after a list update and resets scroll', () => {
    const s = setup();
    s.row.status = 'zrealizowane';
    s.click();
    assert.equal(s.dialog.open, true);
    assert.equal(s.badge.textContent, 'zrealizowane');
    assert.equal(s.badge.dataset.tone, 'positive');
    assert.equal(s.dialog.scrollTop, 0);
    s.dialog.close();
    assert.equal(s.trigger.focused, true);
    s.row.status = 'odrzucone';
    s.click('row');
    assert.equal(s.badge.dataset.tone, 'negative');
});

test('links, edit buttons, inputs and selected text do not open the preview', () => {
    for (const kind of ['link', 'edit', 'input']) {
        const s = setup();
        s.click(kind);
        assert.equal(s.dialog.open, false);
    }
    const s = setup();
    s.window.selection = 'selected note';
    s.click('row');
    assert.equal(s.dialog.open, false);
});

test('only clicks outside dialog bounds dismiss the backdrop', () => {
    const s = setup();
    s.click();
    s.dialogHandlers.click.call(s.dialog, { target: s.dialog, clientX: 40, clientY: 40 });
    assert.equal(s.dialog.open, true);
    s.dialogHandlers.click.call(s.dialog, { target: s.dialog, clientX: 5, clientY: 5 });
    assert.equal(s.dialog.open, false);
    assert.equal(s.trigger.focused, true);
});
