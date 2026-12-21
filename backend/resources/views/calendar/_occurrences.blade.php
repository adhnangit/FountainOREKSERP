{{-- Calendar occurrence rules, shared by the Calendar page and the Marketing dashboard:
     which days an event appears on (one-off, repeating, multi-day task on its working days). --}}
@once
@push('scripts')
<script>
window.CalOcc = {
    /** A multi-day task: not repeating, with a last day after the first. */
    isSpan(ev) {
        const s = (ev.start_at ?? '').slice(0, 10), e = ev.end_date ? String(ev.end_date).slice(0, 10) : '';
        return (ev.recurrence ?? 'none') === 'none' && !!s && !!e && e > s;
    },
    /** Every date from start to last, as YYYY-MM-DD (at most 63). */
    datesBetween(from, to) {
        const out = [];
        if (!from || !to || to < from) return out;
        const d = new Date(from + 'T00:00:00');
        while (toLocalISO(d) <= to && out.length < 63) { out.push(toLocalISO(d)); d.setDate(d.getDate() + 1); }
        return out;
    },
    spanDays(ev) { return CalOcc.datesBetween((ev.start_at ?? '').slice(0, 10), String(ev.end_date ?? '').slice(0, 10)); },
    /** The days the task is worked on. New tasks list every day in steps; older ones listed only days with a step, meaning every day in the range. */
    workingDays(ev) {
        const all = CalOcc.spanDays(ev), listed = (ev.steps ?? []).map(s => s.date);
        return listed.includes(all[0]) ? all.filter(d => listed.includes(d)) : all;
    },
    stepFor(ev, d) { return (ev.steps ?? []).find(s => s.date === d)?.title ?? ''; },
    dayDone(ev, d) { return (ev.completions ?? []).some(c => String(c.occurrence_date).slice(0, 10) === d); },
    addDays(dateStr, n) { const d = new Date(dateStr + 'T00:00:00'); d.setDate(d.getDate() + n); return toLocalISO(d); },

    /** The event's occurrence on dateStr (a copy with occurrence_date, and span info for multi-day tasks), or null. */
    occurrenceOn(ev, dateStr) {
        const evStartDate = (ev.start_at ?? '').slice(0, 10);
        if (!evStartDate) return null;
        const recurrence = ev.recurrence ?? 'none';

        if (recurrence === 'none' || !recurrence) {
            if (CalOcc.isSpan(ev)) {
                const end = String(ev.end_date).slice(0, 10);
                if (dateStr < evStartDate || dateStr > end) return null;
                const days = CalOcc.workingDays(ev), idx = days.indexOf(dateStr);
                if (idx < 0) return null;
                return { ...ev, occurrence_date: dateStr, span: {
                    first: idx === 0, last: idx === days.length - 1,
                    joinPrev: idx > 0 && days[idx - 1] === CalOcc.addDays(dateStr, -1),
                    joinNext: idx < days.length - 1 && days[idx + 1] === CalOcc.addDays(dateStr, 1),
                    weekStart: new Date(dateStr + 'T00:00:00').getDay() === 0,
                    day: idx + 1, total: days.length, step: CalOcc.stepFor(ev, dateStr),
                } };
            }
            return evStartDate === dateStr ? { ...ev, occurrence_date: dateStr } : null;
        }

        const evStart = new Date(evStartDate + 'T00:00:00');
        const occDate = new Date(dateStr + 'T00:00:00');
        if (occDate < evStart) return null;
        if (ev.recurrence_end_date) {
            const endD = new Date(String(ev.recurrence_end_date).slice(0, 10) + 'T00:00:00');
            if (occDate > endD) return null;
        }
        if (recurrence === 'monthly') {
            if (occDate.getDate() === evStart.getDate()) return { ...ev, occurrence_date: dateStr };
        } else if (recurrence === 'yearly') {
            if (occDate.getMonth() === evStart.getMonth() && occDate.getDate() === evStart.getDate()) return { ...ev, occurrence_date: dateStr };
        } else if (recurrence === 'weekly') {
            const days = Array.isArray(ev.recurrence_days) ? ev.recurrence_days : [];
            if (days.includes(occDate.getDay())) return { ...ev, occurrence_date: dateStr };
        }
        return null;
    },

    /** All occurrences on dateStr: multi-day tasks first in a fixed order, then by start time. */
    eventsOn(list, dateStr) {
        const result = [];
        list.forEach(ev => { const occ = CalOcc.occurrenceOn(ev, dateStr); if (occ) result.push(occ); });
        return result.sort((a, b) => {
            if (!!a.span !== !!b.span) return a.span ? -1 : 1;
            if ((a.start_at ?? '') !== (b.start_at ?? '')) return (a.start_at ?? '') < (b.start_at ?? '') ? -1 : 1;
            return a.id - b.id;
        });
    },
};
</script>
@endpush
@endonce
