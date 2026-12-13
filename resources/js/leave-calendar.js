const iso = date => date.toISOString().slice(0, 10);
const parse = value => new Date(`${value}T00:00:00Z`);

export function calendarMonth(start, end, requestedOffset = 0, metadata = {}) {
    const from = parse(start), to = parse(end);
    const lastOffset = (to.getUTCFullYear() - from.getUTCFullYear()) * 12 + to.getUTCMonth() - from.getUTCMonth();
    const offset = Math.max(0, Math.min(lastOffset, requestedOffset));
    const month = new Date(Date.UTC(from.getUTCFullYear(), from.getUTCMonth() + offset, 1));
    const gridStart = new Date(month);
    gridStart.setUTCDate(1 - (month.getUTCDay() + 6) % 7);
    const days = Array.from({ length: 42 }, (_, index) => {
        const date = new Date(gridStart);
        date.setUTCDate(gridStart.getUTCDate() + index);
        const value = iso(date);
        const selected = value >= start && value <= end;
        return { date: value, day: date.getUTCDate(), outside: date.getUTCMonth() !== month.getUTCMonth(),
            selected, start: value === start, end: value === end,
            left: selected && (index % 7 === 0 || value === start),
            right: selected && (index % 7 === 6 || value === end),
            holiday: metadata[value]?.holiday ?? null, working: metadata[value]?.working ?? null };
    });
    return { offset, hasPrevious: offset > 0, hasNext: offset < lastOffset,
        title: new Intl.DateTimeFormat('pl', { month: 'long', year: 'numeric', timeZone: 'UTC' }).format(month), days };
}

export function installLeaveCalendar(root) {
    if (!root || root.dataset.calendarReady) return;
    root.dataset.calendarReady = 'true';
    let offset = 0;
    const metadata = JSON.parse(root.dataset.days || '{}');
    const render = () => {
        const month = calendarMonth(root.dataset.start, root.dataset.end, offset, metadata);
        offset = month.offset;
        root.querySelector('[data-calendar-title]').textContent = month.title[0].toUpperCase() + month.title.slice(1);
        root.querySelector('[data-calendar-step="-1"]').disabled = !month.hasPrevious;
        root.querySelector('[data-calendar-step="1"]').disabled = !month.hasNext;
        const body = root.querySelector('[data-calendar-days]');
        body.replaceChildren();
        for (let week = 0; week < 6; week++) {
            const row = document.createElement('tr');
            month.days.slice(week * 7, week * 7 + 7).forEach(day => {
                const cell = document.createElement('td');
                cell.className = ['h-10 p-0', day.selected && 'leave-range-day', day.left && 'leave-range-left',
                    day.right && 'leave-range-right',
                    day.working === true && 'leave-range-work', day.working === false && 'leave-range-free',
                    day.holiday && 'leave-calendar-holiday',
                    day.outside && 'leave-range-outside'].filter(Boolean).join(' ');
                const time = document.createElement('time');
                time.dateTime = day.date;
                time.textContent = day.day;
                time.setAttribute('aria-label', day.date.split('-').reverse().join('.') + (day.selected ? ', w zakresie wniosku' : '') + (day.holiday ? `, ${day.holiday}` : ''));
                if (day.holiday) {
                    time.title = day.holiday;
                }
                cell.append(time);
                row.append(cell);
            });
            body.append(row);
        }
        const holidays = root.querySelector('[data-calendar-holidays]');
        holidays.replaceChildren();
        month.days.filter(day => day.holiday).forEach(day => {
            const item = document.createElement('li');
            item.textContent = `${day.date.slice(8, 10)}.${day.date.slice(5, 7)} · ${day.holiday}`;
            holidays.append(item);
        });
    };
    root.addEventListener('click', event => {
        const button = event.target.closest('[data-calendar-step]');
        if (!button || button.disabled) return;
        offset += Number(button.dataset.calendarStep);
        render();
    });
}
