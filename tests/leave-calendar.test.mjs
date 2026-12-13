import { test } from 'node:test';
import assert from 'node:assert/strict';
import { calendarMonth } from '../resources/js/leave-calendar.js';

test('one-day leave marks the same day as both range boundaries', () => {
    const month = calendarMonth('2026-12-01', '2026-12-01');
    assert.equal(month.days.length, 42);
    assert.deepEqual(month.days.filter(day => day.selected).map(day => [day.date, day.start, day.end]), [['2026-12-01', true, true]]);
    assert.equal(month.hasNext, false);
    assert.equal(month.hasPrevious, false);
    assert.equal(new Date(month.days[0].date).getUTCDay(), 1);
});

test('range crosses years and navigation is bounded to its months', () => {
    const first = calendarMonth('2026-12-30', '2027-01-03');
    const next = calendarMonth('2026-12-30', '2027-01-03', 1);
    assert.equal(first.hasNext, true);
    assert.equal(first.hasPrevious, false);
    assert.equal(next.hasPrevious, true);
    assert.equal(next.hasNext, false);
    assert.match(next.title, /2027/);
    assert.equal(next.days.filter(day => day.selected).length, 5);
    assert.equal(calendarMonth('2026-12-30', '2027-01-03', -1).offset, 0);
    assert.equal(calendarMonth('2026-12-30', '2027-01-03', 99).offset, 1);
});

test('leap day and long ranges remain correctly highlighted', () => {
    const leap = calendarMonth('2028-02-28', '2028-03-01');
    assert.deepEqual(leap.days.filter(day => day.selected).map(day => day.date), ['2028-02-28', '2028-02-29', '2028-03-01']);
    const middle = calendarMonth('2026-01-01', '2026-12-31', 5);
    assert.equal(middle.days.every(day => day.selected), true);
    assert.equal(middle.hasNext, true);
});

test('leave 451 rounds both sides of the single Monday on its second row', () => {
    for (const offset of [0, 1]) {
        const month = calendarMonth('2026-10-26', '2026-11-02', offset, {
            '2026-11-01': { holiday: 'Wszystkich Świętych', working: false },
            '2026-11-02': { holiday: null, working: true },
        });
        const end = month.days.find(day => day.date === '2026-11-02');
        assert.equal(end.left, true);
        assert.equal(end.right, true);
        assert.equal(end.working, true);
        const holiday = month.days.find(day => day.date === '2026-11-01');
        assert.equal(holiday.holiday, 'Wszystkich Świętych');
        assert.equal(holiday.working, false);
    }
});
