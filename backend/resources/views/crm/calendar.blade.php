@extends('layouts.app')
@section('title', 'CRM · Follow-ups')
@section('page-title', 'CRM — Follow-up Calendar')
@section('page-desc', 'Call & WhatsApp follow-ups, meetings and demonstrations by date')

@section('content')
@include('crm._shared')
<style>
  .cal { display:grid; grid-template-columns:repeat(7,minmax(0,1fr)); }
  .cal-dow { padding:10px 8px; font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--c-ink3); text-align:left; border-bottom:1px solid var(--c-line); }
  .cal-day { min-height:118px; padding:6px; border-right:1px solid var(--c-line); border-bottom:1px solid var(--c-line); cursor:pointer; transition:background .12s; position:relative; }
  .cal-day:nth-child(7n) { border-right:none; }
  .cal-day:hover { background:rgba(99,102,241,.03); }
  .cal-day.out { background:var(--c-soft); }
  .cal-day.out .cal-num { opacity:.4; }
  .cal-day.sel { background:rgba(99,102,241,.06); box-shadow:inset 0 0 0 2px #818cf8; }
  .cal-day.over { background:#eef2ff; box-shadow:inset 0 0 0 2px #6366f1; }
  .cal-num { font-size:12px; font-weight:750; width:26px; height:26px; display:inline-flex; align-items:center; justify-content:center; border-radius:8px; color:var(--c-ink2); }
  .cal-day.today .cal-num { background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; box-shadow:0 3px 10px rgba(79,70,229,.35); }
  .cal-ev { display:flex; align-items:center; gap:5px; padding:3px 6px; margin-top:3px; border-radius:7px; font-size:11px; font-weight:650; white-space:nowrap; overflow:hidden; cursor:grab; border-left:3px solid currentColor; transition:transform .12s; }
  .cal-ev:hover { transform:translateX(1px); }
  .cal-ev .tm { opacity:.75; font-variant-numeric:tabular-nums; flex-shrink:0; }
  .cal-ev .nm { overflow:hidden; text-overflow:ellipsis; color:var(--c-ink); }
  .cal-ev.done { opacity:.5; } .cal-ev.done .nm { text-decoration:line-through; }
  .cal-ev.late { box-shadow:inset 0 0 0 1px #fca5a5; }
  .cal-more { font-size:10.5px; font-weight:700; color:var(--c-ink3); padding:2px 6px; }
  .cal-dots { display:flex; gap:3px; margin-top:4px; flex-wrap:wrap; }
  .cal-dots span { width:7px; height:7px; border-radius:50%; }
  @media (max-width:768px) { .cal-day { min-height:64px; padding:4px; } .cal-ev { display:none; } .cal-more { display:none; } }
  @media (min-width:769px) { .cal-dots { display:none; } }
  .tchip { display:inline-flex; align-items:center; gap:6px; padding:5px 10px; border-radius:99px; font-size:12px; font-weight:700; border:1.5px solid var(--c-line); cursor:pointer; background:var(--c-card); color:var(--c-ink3); transition:all .15s; }
  .tchip.on { color:var(--c-ink); }
  .tchip .d { width:8px; height:8px; border-radius:50%; }
</style>

<div class="crm" x-data="{ ...crmActivityMixin(), ...crmCalendar() }" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'calendar'])

  <div class="flex flex-wrap items-center gap-3 mb-4">
    <div class="flex items-center gap-1">
      <button class="cbtn icon" @click="shift(-1)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path d="M15 19l-7-7 7-7"/></svg></button>
      <button class="cbtn" @click="goToday()">Today</button>
      <button class="cbtn icon" @click="shift(1)"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path d="M9 5l7 7-7 7"/></svg></button>
    </div>
    <h2 class="text-[20px] font-extrabold tracking-tight" x-text="monthLabel()"></h2>
    <div class="flex-1"></div>
    <div class="flex flex-wrap gap-1.5">
      <template x-for="t in CRM.SCHEDULE_TYPES" :key="t">
        <button class="tchip" :class="types.includes(t) && 'on'" :style="types.includes(t) ? `border-color:${CRM.type(t).color}55;background:${CRM.type(t).bg}` : ''" @click="toggleType(t)">
          <span class="d" :style="'background:' + CRM.type(t).color"></span><span x-text="CRM.type(t).label"></span>
        </button>
      </template>
    </div>
    <div class="flex p-[3px] rounded-[10px]" style="background:var(--c-soft);border:1px solid var(--c-line)">
      <button class="cbtn sm" :class="colorBy !== 'type' && 'ghost'" @click="setColorBy('type')">By type</button>
      <button class="cbtn sm" :class="colorBy !== 'rep' && 'ghost'" @click="setColorBy('rep')">By sales person</button>
    </div>
    <select class="cin" style="width:auto" x-model="status" @change="load()">
      <option value="">All</option><option value="pending">Pending</option><option value="done">Completed</option>
    </select>
    <select class="cin" style="width:auto" x-model="rep" @change="load()" x-show="meta?.can?.view_all">
      <option value="">Everyone</option>
      <template x-for="u in meta?.users ?? []" :key="u.id"><option :value="u.id" x-text="u.name"></option></template>
    </select>
  </div>

  <div class="flex flex-wrap items-center gap-1.5 mb-3" x-show="colorBy === 'rep'" x-transition>
    <template x-for="u in meta?.users ?? []" :key="u.id">
      <button class="cchip" style="padding:3px 10px 3px 4px" :class="String(rep) === String(u.id) && 'on'" :style="String(rep) === String(u.id) ? `color:${u.color};background:${u.color}14` : ''"
              @click="rep = String(rep) === String(u.id) ? '' : String(u.id); load()" x-show="meta?.can?.view_all || u.id === meta?.me?.id">
        <span class="cavatar xs" :style="'background:' + u.color" x-text="CRM.initials(u.name)"></span><span x-text="u.name"></span>
      </button>
    </template>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-4 gap-4">
    {{-- Month grid --}}
    <div class="crm-card overflow-hidden xl:col-span-3">
      <div class="cal">
        <template x-for="d in ['Mon','Tue','Wed','Thu','Fri','Sat','Sun']" :key="d"><div class="cal-dow" x-text="d"></div></template>
        <template x-for="day in days()" :key="day.key">
          <div class="cal-day" :class="{ out: !day.inMonth, today: day.key === todayKey, sel: day.key === selected, over: dragOver === day.key }"
               @click="selected = day.key" @dragover.prevent="dragOver = day.key" @dragleave="dragOver === day.key && (dragOver = null)" @drop.prevent="drop(day.key)">
            <div class="flex items-center justify-between">
              <span class="cal-num" x-text="day.d"></span>
              <span class="text-[10px] font-extrabold px-1.5 rounded" style="background:#fee2e2;color:#b91c1c" x-show="lateCount(day.key)" x-text="lateCount(day.key) + ' late'"></span>
            </div>
            <template x-for="e in (byDay[day.key] ?? []).slice(0, 3)" :key="e.id">
              <div class="cal-ev" :class="{ done: e.completed_at, late: isLate(e) }" :style="evStyle(e)"
                   :draggable="!e.completed_at && meta?.can?.manage" @dragstart.stop="dragId = e.id" @dragend="dragId = null; dragOver = null"
                   @click.stop="selected = day.key" :title="CRM.type(e.type).label + ' · ' + e.lead?.customer_name">
                <span class="tm" x-text="CRM.time(e.scheduled_at).replace(':00', '').replace(' ', '').toLowerCase()"></span>
                <span class="nm" x-text="e.lead?.customer_name"></span>
              </div>
            </template>
            <div class="cal-more" x-show="(byDay[day.key] ?? []).length > 3" x-text="'+' + ((byDay[day.key] ?? []).length - 3) + ' more'"></div>
            <div class="cal-dots"><template x-for="e in (byDay[day.key] ?? []).slice(0, 6)" :key="e.id"><span :style="'background:' + (colorBy === 'rep' ? CRM.repColor(e.assigned_to ?? e.lead?.assigned_to) : CRM.type(e.type).color)"></span></template></div>
          </div>
        </template>
      </div>
    </div>

    {{-- Day panel --}}
    <div class="crm-card self-start xl:sticky" style="top:12px">
      <div class="crm-card-hd">
        <div>
          <div class="crm-card-title" x-text="selectedLabel()"></div>
          <div class="crm-card-sub" x-text="(byDay[selected] ?? []).length + ' follow-up' + ((byDay[selected] ?? []).length === 1 ? '' : 's') + ' · drag items on the calendar to reschedule'"></div>
        </div>
      </div>
      <div class="p-2" style="max-height:calc(100vh - 260px);overflow-y:auto">
        <template x-for="e in byDay[selected] ?? []" :key="e.id">
          <div class="cfu items-start">
            <div class="cfu-ic" :style="CRM.badge(CRM.type(e.type))" x-html="CRM.icon(e.type)"></div>
            <div class="flex-1 min-w-0">
              <div class="flex items-center gap-2">
                <span class="cfu-time" x-text="CRM.time(e.scheduled_at)"></span>
                <span class="cbadge" style="background:#d1fae5;color:#047857;padding:1px 7px" x-show="e.completed_at">Done</span>
                <span class="cbadge" style="background:#fee2e2;color:#b91c1c;padding:1px 7px" x-show="isLate(e)">Overdue</span>
              </div>
              <a class="block text-[13.5px] font-bold truncate hover:underline" :href="BASE + '/crm/leads/' + e.lead_id" x-text="e.lead?.customer_name"></a>
              <div class="text-[12px] cmuted truncate" x-text="[CRM.type(e.type).label, e.lead?.business_name, e.assignee?.name].filter(Boolean).join(' · ')"></div>
              <div class="text-[12px] mt-1 line-clamp-2" x-show="e.notes" x-text="e.notes"></div>
              <div class="text-[12px] mt-1" style="color:#4338ca" x-show="e.outcome" x-text="'→ ' + (CRM.OUTCOMES[e.outcome] ?? e.outcome)"></div>
              <div class="flex gap-1 mt-2" x-show="!e.completed_at && meta?.can?.manage">
                <a class="cbtn sm icon" :href="CRM.telLink(e.lead?.contact_no)" title="Call"><span x-html="CRM.icon('call')"></span></a>
                <button class="cbtn sm icon" style="color:#16a34a" @click="waFollowup(e.lead)" title="WhatsApp"><span x-html="CRM.icon('whatsapp')"></span></button>
                <button class="cbtn sm" style="color:#059669" @click="openComplete(e)">✓ Done</button>
                <button class="cbtn sm icon ghost" @click="openEditActivity(e)" title="Reschedule"><span x-html="CRM.icon('note')"></span></button>
              </div>
            </div>
          </div>
        </template>
        <div class="cempty" style="padding:40px 10px" x-show="!(byDay[selected] ?? []).length">
          <div class="art"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg></div>
          <h4>Free day</h4><p class="text-[12.5px]">No follow-ups scheduled.</p>
        </div>
      </div>
    </div>
  </div>

  @include('crm._activity-modals')
</div>
@endsection

@push('scripts')
<script>
function crmCalendar() {
  const now = new Date();
  return {
    meta: null, events: [], byDay: {},
    year: now.getFullYear(), month: now.getMonth(),
    todayKey: CRM.isoDate(now), selected: CRM.isoDate(now),
    colorBy: localStorage.getItem('crm_cal_color') || 'type',
    types: [...CRM.SCHEDULE_TYPES], status: '', rep: '', dragId: null, dragOver: null,

    async init() { this.meta = await CRM.loadMeta(); await this.load(); },
    days() {
      const first = new Date(this.year, this.month, 1);
      const start = new Date(first); start.setDate(1 - ((first.getDay() + 6) % 7)); // back to Monday
      return Array.from({ length: 42 }, (_, i) => {
        const d = new Date(start); d.setDate(start.getDate() + i);
        return { key: CRM.isoDate(d), d: d.getDate(), inMonth: d.getMonth() === this.month };
      });
    },
    async load() {
      const ds = this.days();
      const p = new URLSearchParams({ start: ds[0].key, end: ds[41].key, type: this.types.join(',') });
      if (this.status) p.set('status', this.status);
      if (this.rep) p.set('assigned_to', this.rep);
      this.events = this.types.length ? await apiFetch('/crm/activities?' + p).then(r => r.json()) : [];
      const map = {};
      this.events.forEach(e => (map[CRM.isoDate(e.scheduled_at)] ??= []).push(e));
      this.byDay = map;
    },
    monthLabel() { return new Date(this.year, this.month, 1).toLocaleDateString('en-GB', { month: 'long', year: 'numeric' }); },
    selectedLabel() { return new Date(this.selected + 'T00:00:00').toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }); },
    shift(n) { const d = new Date(this.year, this.month + n, 1); this.year = d.getFullYear(); this.month = d.getMonth(); this.load(); },
    goToday() { this.year = now.getFullYear(); this.month = now.getMonth(); this.selected = this.todayKey; this.load(); },
    toggleType(t) { this.types = this.types.includes(t) ? this.types.filter(x => x !== t) : [...this.types, t]; this.load(); },
    isLate(e) { return !e.completed_at && CRM.dueState(e.scheduled_at) === 'overdue'; },
    lateCount(key) { return (this.byDay[key] ?? []).filter(e => this.isLate(e)).length; },
    async drop(dayKey) {
      const e = this.events.find(x => x.id === this.dragId);
      this.dragOver = null;
      if (!e || CRM.isoDate(e.scheduled_at) === dayKey) return;
      const t = new Date(e.scheduled_at);
      const target = new Date(dayKey + 'T00:00:00'); target.setHours(t.getHours(), t.getMinutes());
      try {
        await apiFetch('/crm/activities/' + e.id, { method: 'PUT', body: JSON.stringify({ scheduled_at: CRM.toLocalInput(target) }) });
        toast('Moved to ' + target.toLocaleDateString('en-GB', { weekday: 'short', day: 'numeric', month: 'short' }));
        this.selected = dayKey;
        await this.load();
      } catch (err) { toast(err.message, 'error'); }
    },
    setColorBy(v) { this.colorBy = v; localStorage.setItem('crm_cal_color', v); },
    /** Chip colour: activity type, or the owning sales person's own colour. */
    evStyle(e) {
      if (this.colorBy === 'rep') { const c = CRM.repColor(e.assigned_to ?? e.lead?.assigned_to); return `background:${c}1f;color:${c}`; }
      return `background:${CRM.type(e.type).bg};color:${CRM.type(e.type).color}`;
    },
    onActivityChanged() { this.load(); },
  };
}
</script>
@endpush
