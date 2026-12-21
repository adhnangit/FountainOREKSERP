@extends('layouts.app')
@section('title', 'Marketing')
@section('page-title', 'Marketing Dashboard')
@section('page-desc', 'Content, campaigns and events at a glance')

@section('content')
@include('calendar._occurrences')
<style>
  .mk-hero { border-radius:18px; padding:22px 24px; color:#fff; background:linear-gradient(135deg,#4c1d95 0%,#6d28d9 45%,#db2777 100%); position:relative; overflow:hidden; }
  .mk-hero::after { content:''; position:absolute; right:-60px; top:-60px; width:220px; height:220px; border-radius:50%; background:rgba(255,255,255,.08); }
  .mk-tile { background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:14px 16px; display:flex; align-items:center; gap:12px; }
  .dark .mk-tile { background:#1e293b; border-color:#334155; }
  .mk-tile-ic { width:40px; height:40px; border-radius:12px; display:flex; align-items:center; justify-content:center; font-size:18px; flex-shrink:0; }
  .mk-card { background:#fff; border:1px solid #e2e8f0; border-radius:16px; overflow:hidden; }
  .dark .mk-card { background:#1e293b; border-color:#334155; }
  .mk-card-hd { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:12px 16px; border-bottom:1px solid #f1f5f9; }
  .dark .mk-card-hd { border-color:#334155; }
  .mk-card-title { font-size:13px; font-weight:800; color:#0f172a; }
  .dark .mk-card-title { color:#f1f5f9; }
  .mk-week { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); }
  @media(max-width:1000px){ .mk-week { grid-template-columns:repeat(2,minmax(0,1fr)); } }
  .mk-day { border-right:1px solid #f1f5f9; padding:10px 8px; min-height:170px; }
  .dark .mk-day { border-color:#334155; }
  .mk-day:last-child { border-right:none; }
  .mk-day.is-today { background:#faf5ff; }
  .dark .mk-day.is-today { background:rgba(124,58,237,.08); }
  .mk-item { border-radius:8px; padding:6px 7px; font-size:11.5px; line-height:1.3; margin-top:6px; border:1px solid; display:flex; gap:6px; align-items:flex-start; }
  .mk-item.is-done .mk-item-title { text-decoration:line-through; opacity:.55; }
  .mk-check { width:16px; height:16px; border-radius:5px; border:1.5px solid currentColor; flex-shrink:0; display:flex; align-items:center; justify-content:center; font-size:10px; opacity:.7; margin-top:1px; }
  .mk-check:hover { opacity:1; }
  .mk-check.on { background:#16a34a; border-color:#16a34a; color:#fff; opacity:1; }
  .mk-row { display:flex; align-items:center; gap:10px; padding:9px 16px; border-bottom:1px solid #f8fafc; }
  .dark .mk-row { border-color:#334155; }
  .mk-dot { width:8px; height:8px; border-radius:50%; flex-shrink:0; }
  .mk-bar { height:8px; border-radius:999px; background:#f1f5f9; overflow:hidden; }
  .dark .mk-bar { background:#334155; }
  .mk-bar > div { height:100%; border-radius:999px; }
</style>

<div x-data="marketingDashboard()" x-init="init()" class="space-y-5 pb-10">

  {{-- No calendar access --}}
  <template x-if="denied">
    <div class="mk-card p-10 text-center text-gray-500">You need Calendar access to see the marketing dashboard. Ask an administrator to add it to your role.</div>
  </template>

  <template x-if="!denied">
    <div class="space-y-5">

      {{-- Hero --}}
      <div class="mk-hero">
        <div class="relative z-10 flex flex-wrap items-center justify-between gap-4">
          <div>
            <div class="text-[12px] font-semibold uppercase tracking-wider" style="color:rgba(255,255,255,.7)" x-text="todayLabel"></div>
            <h2 class="text-[22px] font-black mt-0.5" x-text="greeting + (firstName ? ', ' + firstName : '')"></h2>
            <p class="text-[13px] mt-1" style="color:rgba(255,255,255,.85)" x-text="heroLine"></p>
          </div>
          <div class="flex flex-wrap items-center gap-2">
            <div class="flex rounded-xl overflow-hidden text-[12px] font-bold" style="background:rgba(255,255,255,.15)">
              <button type="button" class="px-3 py-2" :style="scope === 'all' ? 'background:#fff;color:#6d28d9' : 'color:#fff'" @click="scope = 'all'">Everything</button>
              <button type="button" class="px-3 py-2" :style="scope === 'mine' ? 'background:#fff;color:#6d28d9' : 'color:#fff'" @click="scope = 'mine'">Assigned to me</button>
            </div>
            <a href="{{ url('/calendar') }}" class="px-3 py-2 rounded-xl text-[12px] font-bold" style="background:rgba(255,255,255,.15);color:#fff">Open calendar</a>
            <button type="button" x-show="canCreate" @click="addEvent(todayStr)" class="px-3 py-2 rounded-xl text-[12px] font-bold" style="background:#fff;color:#6d28d9">+ Add event</button>
          </div>
        </div>
      </div>

      {{-- KPI tiles --}}
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3">
        <div class="mk-tile">
          <div class="mk-tile-ic" style="background:#f5f3ff">📅</div>
          <div><div class="text-[22px] font-black leading-none" style="color:#6d28d9" x-text="kpi.today"></div><div class="text-[11px] text-gray-400 mt-1 font-semibold">Today</div></div>
        </div>
        <div class="mk-tile">
          <div class="mk-tile-ic" style="background:#eff6ff">🗓️</div>
          <div><div class="text-[22px] font-black leading-none" style="color:#2563eb" x-text="kpi.week"></div><div class="text-[11px] text-gray-400 mt-1 font-semibold">Next 7 days</div></div>
        </div>
        <div class="mk-tile" :style="kpi.overdue ? 'border-color:#fecaca' : ''">
          <div class="mk-tile-ic" style="background:#fef2f2">⏰</div>
          <div><div class="text-[22px] font-black leading-none" style="color:#dc2626" x-text="kpi.overdue"></div><div class="text-[11px] text-gray-400 mt-1 font-semibold">Overdue</div></div>
        </div>
        <div class="mk-tile">
          <div class="mk-tile-ic" style="background:#f0fdf4">✅</div>
          <div class="min-w-0">
            <div class="text-[22px] font-black leading-none" style="color:#16a34a" x-text="kpi.doneMonth"></div>
            <div class="text-[11px] text-gray-400 mt-1 font-semibold" x-text="'Done in ' + monthName + (kpi.dueMonth ? ' · ' + Math.round(kpi.doneMonth / kpi.dueMonth * 100) + '% of due' : '')"></div>
          </div>
        </div>
      </div>

      {{-- This week --}}
      <div class="mk-card">
        <div class="mk-card-hd">
          <div class="mk-card-title">This week</div>
          <div class="text-[11px] text-gray-400">Tick an item when it's posted or done</div>
        </div>
        <div class="mk-week">
          <template x-for="d in week" :key="d.date">
            <div class="mk-day" :class="d.date === todayStr && 'is-today'">
              <div class="flex items-center justify-between">
                <div>
                  <div class="text-[10px] font-bold uppercase tracking-wider" :class="d.date === todayStr ? 'text-violet-600' : 'text-gray-400'" x-text="d.date === todayStr ? 'Today' : d.dow"></div>
                  <div class="text-[15px] font-black text-gray-800 dark:text-gray-100" x-text="d.dayNum"></div>
                </div>
                <button type="button" x-show="canCreate" @click="addEvent(d.date)" class="w-6 h-6 rounded-lg text-gray-300 hover:text-violet-600 hover:bg-violet-50 text-[15px] leading-none" title="Add on this day">+</button>
              </div>
              <template x-for="ev in d.events" :key="ev.id + '-' + ev.occurrence_date">
                <div class="mk-item" :class="isDone(ev) && 'is-done'" :style="itemStyle(ev)" :title="ev.title + (ev.span ? ' — day ' + ev.span.day + ' of ' + ev.span.total : '')">
                  <button type="button" class="mk-check" :class="isDone(ev) && 'on'" x-show="canCreate" @click="toggleDone(ev)" :title="isDone(ev) ? 'Mark not done' : 'Mark done'"><span x-show="isDone(ev)">✓</span></button>
                  <div class="min-w-0 flex-1">
                    <div class="mk-item-title font-bold truncate" x-text="ev.title"></div>
                    <div class="text-[10.5px] opacity-75 truncate" x-text="[ev.span ? (ev.span.day + '/' + ev.span.total + (ev.span.step ? ' · ' + ev.span.step : '')) : '', fmtTime(ev.start_at)].filter(Boolean).join(' · ')"></div>
                  </div>
                </div>
              </template>
              <div x-show="!d.events.length" class="text-[11px] text-gray-300 mt-3">—</div>
            </div>
          </template>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-4">
        {{-- Overdue --}}
        <div class="mk-card">
          <div class="mk-card-hd">
            <div class="mk-card-title">⏰ Overdue</div>
            <span class="text-[11px] font-bold px-2 py-0.5 rounded-full" :style="overdue.length ? 'background:#fef2f2;color:#dc2626' : 'background:#f0fdf4;color:#16a34a'" x-text="overdue.length ? overdue.length + ' late' : 'All caught up'"></span>
          </div>
          <div class="overflow-y-auto" style="max-height:320px">
            <template x-for="ev in overdue" :key="ev.id + '-' + ev.occurrence_date">
              <div class="mk-row">
                <span class="mk-dot" :style="'background:' + typeColor(ev.type).dot"></span>
                <div class="min-w-0 flex-1">
                  <div class="text-[12.5px] font-semibold text-gray-800 dark:text-gray-100 truncate" x-text="ev.title + (ev.span?.step ? ' · ' + ev.span.step : '')"></div>
                  <div class="text-[11px] text-red-500 font-semibold" x-text="fmtDate(ev.occurrence_date) + ' · ' + daysLate(ev.occurrence_date)"></div>
                </div>
                <button type="button" x-show="canCreate" @click="toggleDone(ev)" class="text-[11px] font-bold px-2 py-1 rounded-lg text-green-700 hover:bg-green-50">✓ Done</button>
              </div>
            </template>
            <div x-show="!overdue.length" class="text-center text-[12px] text-gray-400 py-10">🎉 Nothing overdue</div>
          </div>
        </div>

        {{-- Multi-day tasks --}}
        <div class="mk-card">
          <div class="mk-card-hd">
            <div class="mk-card-title">🧩 Multi-day tasks</div>
            <span class="text-[11px] text-gray-400" x-text="spans.length + ' in progress'"></span>
          </div>
          <div class="overflow-y-auto" style="max-height:320px">
            <template x-for="t in spans" :key="t.ev.id">
              <div class="px-4 py-3 border-b border-gray-50 dark:border-gray-700/50">
                <div class="flex items-center justify-between gap-2">
                  <div class="text-[12.5px] font-bold text-gray-800 dark:text-gray-100 truncate" x-text="t.ev.title"></div>
                  <div class="text-[11px] font-bold text-gray-500 whitespace-nowrap" x-text="t.done + '/' + t.total"></div>
                </div>
                <div class="mk-bar mt-1.5"><div :style="'width:' + (t.done / t.total * 100) + '%;background:' + typeColor(t.ev.type).dot"></div></div>
                <div class="text-[11px] mt-1.5" :class="t.next && t.next.date < todayStr ? 'text-red-500 font-semibold' : 'text-gray-500'"
                     x-text="t.next ? 'Next: ' + (t.next.step || 'Day ' + t.next.day) + ' · ' + fmtDate(t.next.date) : 'All days done'"></div>
              </div>
            </template>
            <div x-show="!spans.length" class="text-center text-[12px] text-gray-400 py-10">No multi-day tasks running</div>
          </div>
        </div>

        {{-- Coming up --}}
        <div class="mk-card">
          <div class="mk-card-hd">
            <div class="mk-card-title">🚀 Coming up</div>
            <span class="text-[11px] text-gray-400">next 30 days, after this week</span>
          </div>
          <div class="overflow-y-auto" style="max-height:320px">
            <template x-for="g in upcoming" :key="g.date">
              <div>
                <div class="px-4 pt-2.5 pb-1 text-[10.5px] font-bold uppercase tracking-wider text-gray-400" x-text="fmtDate(g.date)"></div>
                <template x-for="ev in g.events" :key="ev.id + '-' + ev.occurrence_date">
                  <div class="mk-row" style="padding-top:6px;padding-bottom:6px">
                    <span class="mk-dot" :style="'background:' + typeColor(ev.type).dot"></span>
                    <div class="text-[12.5px] font-semibold text-gray-700 dark:text-gray-200 truncate flex-1" x-text="ev.title + (ev.span?.step ? ' · ' + ev.span.step : '')"></div>
                    <span class="text-[10.5px] text-gray-400 whitespace-nowrap" x-text="fmtTime(ev.start_at)"></span>
                  </div>
                </template>
              </div>
            </template>
            <div x-show="!upcoming.length" class="text-center text-[12px] text-gray-400 py-10">Nothing planned yet</div>
          </div>
        </div>
      </div>

      {{-- This month by type --}}
      <div class="mk-card">
        <div class="mk-card-hd">
          <div class="mk-card-title" x-text="monthName + ' by type'"></div>
          <span class="text-[11px] text-gray-400" x-text="kpi.month + ' items this month'"></span>
        </div>
        <div class="px-5 py-4 space-y-3">
          <template x-for="r in byType" :key="r.v">
            <div class="flex items-center gap-3">
              <div class="w-32 flex-shrink-0 flex items-center gap-2 text-[12.5px] font-semibold text-gray-700 dark:text-gray-200">
                <span class="mk-dot" :style="'background:' + r.dot"></span><span x-text="r.l"></span>
              </div>
              <div class="flex-1 mk-bar" style="height:10px"><div :style="'width:' + (r.total / maxType * 100) + '%;background:' + r.dot"></div></div>
              <div class="w-24 text-right text-[12px] tabular-nums text-gray-500"><b class="text-gray-800 dark:text-gray-100" x-text="r.total"></b> · <span x-text="r.done + ' done'"></span></div>
            </div>
          </template>
          <div x-show="!byType.length" class="text-center text-[12px] text-gray-400 py-4">Nothing on the calendar this month</div>
        </div>
      </div>

    </div>
  </template>
</div>
@endsection

@push('scripts')
<script>
function marketingDashboard() {
  const T = new Date(); T.setHours(0, 0, 0, 0);
  const todayStr = toLocalISO(T);
  const me = JSON.parse(localStorage.getItem('medri_user') || '{}');
  const perms = me.permissions ?? [];
  const isSuper = !!me.is_super_admin || (me.roles ?? []).includes('super_admin');
  return {
    items: [], loaded: false, scope: 'all', todayStr,
    denied: !(isSuper || perms.includes('calendar.view')),
    canCreate: isSuper || perms.includes('calendar.create'),
    firstName: String(me.name ?? '').split(' ')[0],
    types: [
      { v: 'meeting',          l: 'Meeting',          bg: '#eff6ff', text: '#1d4ed8', border: '#bfdbfe', dot: '#3b82f6' },
      { v: 'customer_visit',   l: 'Customer Visit',   bg: '#f5f3ff', text: '#6d28d9', border: '#ddd6fe', dot: '#8b5cf6' },
      { v: 'follow_up',        l: 'Follow Up',        bg: '#fff7ed', text: '#c2410c', border: '#fed7aa', dot: '#f97316' },
      { v: 'payment_reminder', l: 'Payment Reminder', bg: '#fef2f2', text: '#b91c1c', border: '#fecaca', dot: '#ef4444' },
      { v: 'delivery',         l: 'Delivery',         bg: '#f0fdf4', text: '#15803d', border: '#bbf7d0', dot: '#22c55e' },
      { v: 'other',            l: 'Other',            bg: '#f8fafc', text: '#475569', border: '#e2e8f0', dot: '#94a3b8' },
    ],

    async init() {
      if (this.denied) return;
      try {
        const r = await fetch(API + '/events', { headers: authHeaders() });
        if (r.status === 403) { this.denied = true; return; }
        const d = await r.json();
        this.items = Array.isArray(d) ? d : (d.data ?? []);
      } catch (e) { toast('Could not load the calendar', 'error'); }
      this.loaded = true;
    },

    // ── What's shown ──
    get list() {
      if (this.scope === 'all') return this.items;
      return this.items.filter(e => e.created_by === me.id || (e.attendees ?? []).some(a => a.id === me.id));
    },
    on(date) { return CalOcc.eventsOn(this.list, date); },
    range(from, days) { return Array.from({ length: days }, (_, i) => CalOcc.addDays(from, i)); },
    get week() {
      return this.range(todayStr, 7).map(date => {
        const d = new Date(date + 'T00:00:00');
        return { date, dow: d.toLocaleDateString('en-GB', { weekday: 'short' }), dayNum: d.toLocaleDateString('en-GB', { day: 'numeric', month: 'short' }), events: this.on(date) };
      });
    },
    get overdue() {
      return this.range(CalOcc.addDays(todayStr, -60), 60).flatMap(d => this.on(d)).filter(ev => !this.isDone(ev))
        .sort((a, b) => a.occurrence_date < b.occurrence_date ? -1 : 1);
    },
    get upcoming() {
      return this.range(CalOcc.addDays(todayStr, 7), 23).map(date => ({ date, events: this.on(date) })).filter(g => g.events.length);
    },
    get spans() {
      return this.list.filter(ev => CalOcc.isSpan(ev) && String(ev.end_date).slice(0, 10) >= CalOcc.addDays(todayStr, -14))
        .map(ev => {
          const days = CalOcc.workingDays(ev);
          const done = days.filter(d => CalOcc.dayDone(ev, d)).length;
          const nd = days.find(d => !CalOcc.dayDone(ev, d));
          return { ev, total: days.length, done, next: nd ? { date: nd, day: days.indexOf(nd) + 1, step: CalOcc.stepFor(ev, nd) } : null };
        })
        .filter(t => t.done < t.total)
        .sort((a, b) => (a.next?.date ?? '') < (b.next?.date ?? '') ? -1 : 1);
    },
    get monthDays() {
      const y = T.getFullYear(), m = T.getMonth();
      return this.range(toLocalISO(new Date(y, m, 1)), new Date(y, m + 1, 0).getDate());
    },
    get monthItems() { return this.monthDays.flatMap(d => this.on(d)); },
    get byType() {
      const items = this.monthItems;
      return this.types.map(t => {
        const mine = items.filter(e => (e.type ?? 'other') === t.v);
        return { ...t, total: mine.length, done: mine.filter(e => this.isDone(e)).length };
      }).filter(r => r.total);
    },
    get maxType() { return Math.max(1, ...this.byType.map(r => r.total)); },
    get kpi() {
      const month = this.monthItems, due = month.filter(e => e.occurrence_date <= todayStr);
      return {
        today: this.on(todayStr).length,
        week: this.week.reduce((s, d) => s + d.events.length, 0),
        overdue: this.overdue.length,
        month: month.length,
        dueMonth: due.length,
        doneMonth: month.filter(e => this.isDone(e)).length,
      };
    },

    // ── Labels ──
    get monthName() { return T.toLocaleDateString('en-GB', { month: 'long' }); },
    get todayLabel() { return T.toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }); },
    get greeting() { const h = new Date().getHours(); return h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening'; },
    get heroLine() {
      if (!this.loaded) return 'Loading your calendar…';
      const k = this.kpi, parts = [];
      parts.push(k.today ? k.today + ' item' + (k.today === 1 ? '' : 's') + ' today' : 'Nothing scheduled today');
      if (k.overdue) parts.push(k.overdue + ' overdue');
      parts.push(k.week + ' in the next 7 days');
      return parts.join(' · ');
    },
    typeColor(t) { return this.types.find(x => x.v === t) ?? this.types[this.types.length - 1]; },
    itemStyle(ev) { const c = this.typeColor(ev.type); return `background:${c.bg};color:${c.text};border-color:${c.border}`; },
    fmtDate(d) { return new Date(d + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }); },
    fmtTime(dt) {
      const t = String(dt ?? '').slice(11, 16);
      if (!t || t === '00:00') return '';
      const [h, m] = t.split(':').map(Number);
      return ((h % 12) || 12) + (m ? ':' + String(m).padStart(2, '0') : '') + ' ' + (h >= 12 ? 'PM' : 'AM');
    },
    daysLate(d) { const n = Math.round((T - new Date(d + 'T00:00:00')) / 864e5); return n === 1 ? 'yesterday' : n + ' days late'; },

    // ── Actions ──
    isDone(ev) { return CalOcc.dayDone(ev, ev.occurrence_date); },
    async toggleDone(ev) {
      try {
        const r = await apiFetch('/events/' + ev.id + '/complete', { method: 'POST', body: JSON.stringify({ occurrence_date: ev.occurrence_date }) });
        const d = await r.json();
        const i = this.items.findIndex(e => e.id === ev.id);
        if (i >= 0) this.items.splice(i, 1, { ...this.items[i], completions: d.completions });
      } catch (e) { toast(e.message ?? 'Could not update', 'error'); }
    },
    /** Open the calendar's Add Event form for that day (the calendar reads this on load). */
    addEvent(date) {
      try { sessionStorage.setItem('calendar_task_prefill', JSON.stringify({ date, type: 'other' })); } catch (e) {}
      location.href = '{{ url('/calendar') }}';
    },
  };
}
</script>
@endpush
