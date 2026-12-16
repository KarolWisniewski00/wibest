export function leaveRangePicker(start, end, wire, type, notify = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail })), singleDay = false) {
    return {
        start, end, timer: null,
        pick(date) {
            if (singleDay) { this.start = date; this.end = date; }
            else if (!this.start || this.end) { this.start = date; this.end = null; }
            else { this.end = date; if (this.end < this.start) [this.start, this.end] = [this.end, this.start]; }
            // Both calendars read this local state. The next wizard action sends these values with its request.
            wire.$set('state.start_time', this.start, false);
            wire.$set('state.end_time', this.end, false);
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                if (type !== null) notify('leave-selected', { data: [type, this.start ?? '', this.end ?? ''] });
                notify('date-start-end-selected', { data: [this.start ?? '', this.end ?? ''] });
            }, 120);
        },
        format(date) { return date ? date.split('-').reverse().join('.') : ''; },
        inRange(date) { return !!(this.start && this.end && date >= this.start && date <= this.end); },
        dayClass(date, taken) {
            if (date === this.start || date === this.end) return taken ? 'leave-pick-rose-edge' : 'leave-pick-green-edge';
            if (this.inRange(date)) return taken ? 'leave-pick-rose-range' : 'leave-pick-green-range';
            return taken ? 'leave-pick-taken' : 'leave-pick-available';
        },
        destroy() { clearTimeout(this.timer); },
    };
}

export function rcpDayPicker(wire, notify = (name, detail) => window.dispatchEvent(new CustomEvent(name, { detail }))) {
    return {
        ...leaveRangePicker(null, null, wire, null, notify),
        get start() { return wire.state.start_time ?? null; },
        get end() {
            if (!this.start || !wire.state.night) return this.start;
            const date = new Date(`${this.start}T00:00:00Z`);
            date.setUTCDate(date.getUTCDate() + 1);
            return date.toISOString().slice(0, 10);
        },
        pick(date) {
            wire.$set('state.start_time', date, false);
            wire.$set('state.end_time', this.end, false);
            clearTimeout(this.timer);
            this.timer = setTimeout(() => {
                notify('date-start-end-selected', { data: [this.start ?? '', this.end ?? ''] });
                wire.$call('getTimeAndTypeChecked');
            }, 120);
        },
    };
}
