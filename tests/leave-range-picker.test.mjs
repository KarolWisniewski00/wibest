import { test } from 'node:test';
import assert from 'node:assert/strict';
import { leaveRangePicker, rcpDayPicker } from '../resources/js/leave-range-picker.js';

function picker(start = null, end = null) {
    const updates = [];
    const state = leaveRangePicker(start, end, { $set: (...args) => updates.push(args) }, 'urlop', () => {});
    return { state, updates };
}

test('rapid clicks in different months complete the range without a server response', () => {
    const { state, updates } = picker();
    state.pick('2026-10-26');
    state.pick('2026-11-02');
    assert.equal(state.start, '2026-10-26');
    assert.equal(state.end, '2026-11-02');
    assert.equal(state.inRange('2026-11-01'), true);
    assert.deepEqual(updates.at(-1), ['state.end_time', '2026-11-02', false]);
    assert.equal(updates.every(update => update[2] === false), true);
    state.destroy();
});

test('reverse selection, a single day and restarting preserve the current rules', () => {
    const { state } = picker();
    state.pick('2026-11-02'); state.pick('2026-10-26');
    assert.equal(state.start, '2026-10-26'); assert.equal(state.end, '2026-11-02');
    state.pick('2026-12-01');
    assert.equal(state.start, '2026-12-01'); assert.equal(state.end, null);
    state.pick('2026-12-01');
    assert.equal(state.end, '2026-12-01');
    assert.equal(state.inRange('2026-12-02'), false);
    state.destroy();
});

test('editing starts from existing dates and blocked interior days remain highlighted as conflicts', () => {
    const { state } = picker('2026-10-26', '2026-11-02');
    assert.match(state.dayClass('2026-10-30', true), /rose/);
    assert.match(state.dayClass('2026-10-30', false), /green/);
    assert.equal(state.format(state.end), '02.11.2026');
    state.pick('2026-11-10');
    assert.equal(state.end, null);
    state.destroy();
});

test('a Saturday holiday request selects and replaces a complete single day', () => {
    const updates = [];
    const state = leaveRangePicker(null, null, { $set: (...args) => updates.push(args) }, 'wolne za święto w sobotę', () => {}, true);
    state.pick('2026-12-28');
    assert.equal(state.start, '2026-12-28');
    assert.equal(state.end, '2026-12-28');
    state.pick('2026-12-30');
    assert.deepEqual(updates.slice(-2), [
        ['state.start_time', '2026-12-30', false],
        ['state.end_time', '2026-12-30', false],
    ]);
    state.destroy();
});

test('RCP synchronizes its range without emitting an e-request preview event', async () => {
    const events = [];
    const state = leaveRangePicker(null, null, { $set() {} }, null, (name, detail) => events.push({ name, detail }));
    state.pick('2026-10-26'); state.pick('2026-11-02');
    await new Promise(resolve => setTimeout(resolve, 150));
    assert.deepEqual(events, [{ name: 'date-start-end-selected', detail: { data: ['2026-10-26', '2026-11-02'] } }]);
    state.destroy();
});

test('single-session picker selects one day and respects night changes across years', async () => {
    const calls = [], updates = [];
    const wire = { state: { start_time: '2026-11-07', night: false },
        $set(path, value, live) { this.state[path.split('.')[1]] = value; updates.push([path, value, live]); },
        $call(name) { calls.push(name); },
    };
    const picker = rcpDayPicker(wire, () => {});
    assert.equal(picker.start, '2026-11-07');
    picker.pick('2026-11-08'); picker.pick('2026-11-09');
    assert.equal(picker.start, '2026-11-09');
    assert.equal(picker.end, '2026-11-09');
    wire.state.night = true;
    picker.pick('2026-12-31');
    assert.equal(picker.end, '2027-01-01');
    assert.equal(wire.state.end_time, '2027-01-01');
    wire.state.night = false;
    assert.equal(picker.end, '2026-12-31');
    assert.equal(updates.every(update => update[2] === false), true);
    await new Promise(resolve => setTimeout(resolve, 150));
    assert.deepEqual(calls, ['getTimeAndTypeChecked']);
    picker.destroy();
});
