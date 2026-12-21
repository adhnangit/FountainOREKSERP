@extends('layouts.app')
@section('title', 'CRM · Leads')
@section('page-title', 'CRM — Leads')
@section('page-desc', 'Every enquiry, its source, owner and next follow-up')

@section('crm-actions')
  <button class="cbtn" @click="exportCsv()" :disabled="exporting">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg>
    <span x-text="exporting ? 'Exporting…' : 'Export'"></span>
  </button>
  <button class="cbtn pri" @click="openLeadCreate()" x-show="meta?.can?.manage">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg> New Lead
  </button>
@endsection

@section('content')
@include('crm._shared')
<style>
  .lq { display:flex; gap:6px; flex-wrap:wrap; }
  .lq button { display:inline-flex; align-items:center; gap:7px; padding:7px 12px; border-radius:10px; font-size:12.5px; font-weight:650; color:var(--c-ink2); background:transparent; border:1px solid transparent; cursor:pointer; transition:all .15s; }
  .lq button:hover { background:var(--c-soft); }
  .lq button.on { background:var(--c-card); border-color:var(--c-line); color:var(--c-ink); box-shadow:var(--sh-1); }
  .lq .n { font-size:11px; font-weight:800; padding:0 7px; border-radius:99px; background:var(--c-soft); color:var(--c-ink2); font-variant-numeric:tabular-nums; }
  .lq button.on .n { background:#eef2ff; color:#4338ca; }
  .lq .n.red { background:#fee2e2; color:#b91c1c; }

  .vt { display:flex; padding:3px; border-radius:10px; background:var(--c-soft); border:1px solid var(--c-line); }
  .vt button { display:flex; align-items:center; gap:6px; padding:5px 11px; border-radius:7px; font-size:12px; font-weight:700; color:var(--c-ink3); border:none; background:transparent; cursor:pointer; }
  .vt button.on { background:var(--c-card); color:var(--c-ink); box-shadow:0 1px 3px rgba(0,0,0,.08); }
  .vt svg { width:14px; height:14px; }

  .fu-chip { display:inline-flex; align-items:center; gap:6px; font-size:12px; font-weight:700; padding:4px 9px; border-radius:8px; white-space:nowrap; }
  .fu-chip.overdue { background:#fee2e2; color:#b91c1c; } .fu-chip.today { background:#fef3c7; color:#b45309; } .fu-chip.upcoming { background:var(--c-soft); color:var(--c-ink2); } .fu-chip.none { color:var(--c-ink3); font-weight:600; }
  .dark .fu-chip.overdue { background:rgba(185,28,28,.2); color:#fca5a5; } .dark .fu-chip.today { background:rgba(180,83,9,.2); color:#fcd34d; }
  .qa { width:28px; height:28px; border-radius:8px; display:inline-flex; align-items:center; justify-content:center; color:var(--c-ink3); transition:all .15s; }
  .qa:hover { background:var(--c-soft); color:var(--c-ink); }
  .qa.wa:hover { background:#dcfce7; color:#16a34a; }
  .qa svg { width:15px; height:15px; }

  /* Kanban */
  .kb { display:flex; gap:12px; overflow-x:auto; padding-bottom:12px; align-items:flex-start; min-height:60vh; }
  .kb-col { flex:0 0 272px; background:var(--c-soft); border:1px solid var(--c-line); border-radius:16px; display:flex; flex-direction:column; max-height:calc(100vh - 290px); transition:background .15s, border-color .15s; }
  .kb-col.over { background:#eef2ff; border-color:#a5b4fc; }
  .dark .kb-col.over { background:rgba(99,102,241,.12); }
  .kb-hd { padding:12px 14px 10px; display:flex; align-items:center; gap:8px; }
  .kb-hd .bar { width:4px; height:16px; border-radius:4px; }
  .kb-hd .t { font-size:12.5px; font-weight:800; flex:1; }
  .kb-hd .c { font-size:11px; font-weight:800; padding:1px 8px; border-radius:99px; background:var(--c-card); color:var(--c-ink2); border:1px solid var(--c-line); }
  .kb-val { font-size:11px; color:var(--c-ink3); font-weight:600; padding:0 14px 8px; }
  .kb-body { padding:0 8px 8px; overflow-y:auto; display:flex; flex-direction:column; gap:8px; min-height:40px; }
  .kb-card { background:var(--c-card); border:1px solid var(--c-line); border-radius:13px; padding:11px 12px; cursor:grab; box-shadow:0 1px 2px rgba(15,23,42,.04); transition:box-shadow .15s, transform .15s; }
  .kb-card:hover { box-shadow:0 8px 20px rgba(15,23,42,.08); transform:translateY(-1px); }
  .kb-card.drag { opacity:.4; }

  /* Follow-up sequence */
  .seq-tg { width:22px; height:22px; border-radius:7px; display:flex; align-items:center; justify-content:center; color:var(--c-ink3); border:none; background:transparent; cursor:pointer; flex-shrink:0; margin-left:-6px; transition:all .15s; }
  .seq-tg:hover { background:var(--c-soft); color:var(--c-ink); }
  .seq-tg svg { width:12px; height:12px; transition:transform .2s; }
  .seq-tg.open svg { transform:rotate(90deg); }
  .seq-mini { display:flex; gap:3px; margin-top:5px; cursor:pointer; }
  .seq-mini span { width:17px; height:17px; border-radius:5px; font-size:9px; font-weight:800; display:flex; align-items:center; justify-content:center; background:var(--c-soft); color:var(--c-ink3); border:1px solid var(--c-line); }
  .seq-mini span.ok { background:#059669; border-color:#059669; color:#fff; }
  .seq-mini span.next { background:#eef2ff; border-color:#a5b4fc; color:#4338ca; }
  .seq-mini span.na { opacity:.35; }
  .seq-row td { background:var(--c-soft); padding:14px 18px 16px 56px !important; }
  .ctable tbody .seq-row:hover { background:transparent; }
  .seq-wrap { display:flex; gap:28px; flex-wrap:wrap; }
  .seq-h { font-size:10.5px; font-weight:800; text-transform:uppercase; letter-spacing:.08em; color:var(--c-ink2); margin-bottom:8px; }
  .seq-steps { display:flex; flex-direction:column; gap:6px; }
  .seq-step { display:flex; align-items:center; gap:9px; }
  .seq-step .d { width:24px; height:24px; border-radius:8px; display:flex; align-items:center; justify-content:center; border:1.5px solid var(--c-line); background:var(--c-card); color:var(--c-ink3); flex-shrink:0; }
  .seq-step.ok .d { background:#059669; border-color:#059669; color:#fff; }
  .seq-step.na { opacity:.45; }
  .seq-step .t { font-size:12px; font-weight:700; } .seq-step .s { font-size:11px; color:var(--c-ink3); }
  .seq-chain { display:flex; gap:8px; overflow-x:auto; padding-bottom:4px; }
  .seq-fu { position:relative; min-width:128px; padding:9px 11px; border-radius:12px; background:var(--c-card); border:1px solid var(--c-line); }
  .seq-fu:not(:last-child)::after { content:''; position:absolute; right:-9px; top:50%; width:9px; height:2px; background:var(--c-line); }
  .seq-fu .n { position:absolute; top:-8px; left:9px; font-size:9.5px; font-weight:800; padding:1px 6px; border-radius:99px; background:var(--c-ink); color:var(--c-card); }
  .seq-fu.done { border-color:#a7f3d0; } .seq-fu.done .n { background:#059669; color:#fff; }
  .seq-fu.overdue { border-color:#fca5a5; background:#fff5f5; } .seq-fu.overdue .n { background:#dc2626; color:#fff; }
  .seq-fu.today { border-color:#fcd34d; } .seq-fu.today .n { background:#d97706; color:#fff; }
  .dark .seq-fu.overdue { background:rgba(220,38,38,.1); }
  .seq-fu.add { border-style:dashed; color:#4f46e5; font-size:12px; font-weight:700; cursor:pointer; min-width:100px; text-align:center; }
</style>

<div class="crm" x-data="{ ...crmLeadFormMixin(), ...crmActivityMixin(), ...leadsPage() }" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'leads'])

  {{-- Quick filters + view toggle --}}
  <div class="flex flex-col lg:flex-row lg:items-center gap-3 mb-3">
    <div class="lq">
      <template x-for="q in quick" :key="q.key">
        <button :class="activeQuick === q.key && 'on'" @click="applyQuick(q.key)">
          <span x-text="q.label"></span>
          <span class="n" :class="q.red && stats[q.stat] > 0 && 'red'" x-show="q.stat" x-text="stats[q.stat] ?? 0"></span>
        </button>
      </template>
    </div>
    <div class="flex-1"></div>
    <div class="vt">
      <button :class="view === 'table' && 'on'" @click="setView('table')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M4 6h16M4 12h16M4 18h16"/></svg>List</button>
      <button :class="view === 'board' && 'on'" @click="setView('board')"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M9 17V7m0 10a2 2 0 01-2 2H5a2 2 0 01-2-2V7a2 2 0 012-2h2a2 2 0 012 2m0 10a2 2 0 002 2h2a2 2 0 002-2M9 7a2 2 0 012-2h2a2 2 0 012 2m0 10V7m0 10a2 2 0 002 2h2a2 2 0 002-2V7a2 2 0 00-2-2h-2a2 2 0 00-2 2"/></svg>Board</button>
    </div>
  </div>

  {{-- Filters --}}
  <div class="crm-card p-3 mb-4">
    <div class="flex flex-wrap items-center gap-2">
      <div class="csearch flex-1" style="min-width:220px;max-width:360px">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input class="cin" x-model="f.search" @input.debounce.350ms="reload()" placeholder="Search name, business, phone, LD-…">
      </div>
      <select class="cin" style="width:auto" x-model="f.progress" @change="reload()" title="What has actually happened with the lead">
        <option value="">All statuses</option>
        <template x-for="p in CRM.PROGRESS" :key="p[0]"><option :value="p[0]" x-text="p[1]"></option></template>
      </select>
      <select class="cin" style="width:auto" x-model="f.stage" @change="reload()" x-show="view === 'table'" title="Pipeline stage">
        <option value="">All stages</option>
        <template x-for="s in CRM.STAGE_KEYS" :key="s"><option :value="s" x-text="CRM.stage(s).label"></option></template>
      </select>
      <select class="cin" style="width:auto" x-model="f.lead_source" @change="reload()">
        <option value="">All sources</option>
        <template x-for="s in meta?.lead_sources ?? []" :key="s.id"><option :value="s.name" x-text="s.name"></option></template>
      </select>
      <select class="cin" style="width:auto" x-model="f.assigned_to" @change="reload()" x-show="meta?.can?.view_all">
        <option value="">All sales people</option>
        <option value="unassigned">Unassigned</option>
        <template x-for="u in meta?.users ?? []" :key="u.id"><option :value="u.id" x-text="u.name"></option></template>
      </select>
      <button class="cbtn" @click="showMore = !showMore" :class="moreCount() && 'pri'">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M3 4h18l-7 8v6l-4 2v-8L3 4z"/></svg>
        Filters <span x-show="moreCount()" x-text="'(' + moreCount() + ')'"></span>
      </button>
      <button class="cbtn ghost" x-show="hasFilters()" @click="clearFilters()">Clear</button>
      <div class="flex-1"></div>
      <select class="cin" style="width:auto" x-model="f.sort" @change="reload()" x-show="view === 'table'">
        <option value="latest">Newest first</option>
        <option value="followup">Next follow-up</option>
        <option value="value">Highest value</option>
        <option value="name">Name A–Z</option>
        <option value="oldest">Oldest first</option>
      </select>
    </div>
    <div x-show="showMore" x-transition class="grid grid-cols-2 md:grid-cols-3 lg:grid-cols-6 gap-3 pt-3 mt-3" style="border-top:1px solid var(--c-line)">
      <div><label class="clbl">District</label>
        <select class="cin" x-model="f.district" @change="reload()"><option value="">Any</option><template x-for="d in meta?.districts ?? []" :key="d.name"><option :value="d.name" x-text="d.name"></option></template></select></div>
      <div><label class="clbl">Machine type</label>
        <select class="cin" x-model="f.machine_type" @change="reload()"><option value="">Any</option><option value="vehicle">Vehicle model</option><option value="shop">Shop model</option></select></div>
      <div><label class="clbl">Business type</label>
        <select class="cin" x-model="f.business_type" @change="reload()"><option value="">Any</option><template x-for="b in meta?.business_types ?? []" :key="b.id"><option :value="b.name" x-text="b.name"></option></template></select></div>
      <div><label class="clbl">Temperature</label>
        <select class="cin" x-model="f.temperature" @change="reload()"><option value="">Any</option><option value="hot">🔥 Hot</option><option value="warm">☀️ Warm</option><option value="cold">❄️ Cold</option></select></div>
      <div><label class="clbl">Lead date from</label><input type="date" class="cin" x-model="f.date_from" @change="reload()"></div>
      <div><label class="clbl">Lead date to</label><input type="date" class="cin" x-model="f.date_to" @change="reload()"></div>
    </div>
  </div>

  {{-- Sales team colour legend (click to filter) --}}
  <div class="flex flex-wrap items-center gap-1.5 mb-3" x-show="meta?.can?.view_all && (meta?.users ?? []).length > 1">
    <span class="text-[11px] font-bold uppercase tracking-wider cmuted mr-1">Sales team</span>
    <template x-for="u in meta?.users ?? []" :key="u.id">
      <button class="cchip" style="padding:3px 10px 3px 4px" :class="String(f.assigned_to) === String(u.id) && 'on'"
              :style="String(f.assigned_to) === String(u.id) ? `color:${u.color};background:${u.color}14` : ''"
              @click="f.assigned_to = String(f.assigned_to) === String(u.id) ? '' : String(u.id); reload()">
        <span class="cavatar xs" :style="'background:' + u.color" x-text="CRM.initials(u.name)"></span><span x-text="u.name"></span>
      </button>
    </template>
  </div>

  {{-- ═════════ TABLE ═════════ --}}
  <div x-show="view === 'table'" class="crm-card overflow-hidden">
    <div class="overflow-x-auto">
      <table class="ctable">
        <thead><tr>
          <th>Lead</th><th>Contact</th><th>Source</th><th>Interest</th><th>Status</th><th>Next follow-up</th><th>Sales person</th><th class="text-right">Value</th><th></th>
        </tr></thead>
        <tbody x-show="loading && !leads.length">
          <template x-for="i in 6" :key="i"><tr><td colspan="9"><div class="cskel" style="height:34px"></div></td></tr></template>
        </tbody>
          <template x-for="l in leads" :key="l.id">
          <tbody>
            <tr class="crow-link" @click="go(l)">
              <td :style="'box-shadow:inset 3px 0 0 ' + (l.assigned_to ? CRM.repColor(l.assigned_to) : 'transparent')">
                <div class="flex items-center gap-3">
                  <button class="seq-tg" :class="expanded[l.id] && 'open'" @click.stop="toggleSeq(l)" title="Show follow-up sequence">
                    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.6"><path d="M9 5l7 7-7 7"/></svg>
                  </button>
                  <div class="cavatar" :style="'background:' + CRM.avatar(l.customer_name)" x-text="CRM.initials(l.customer_name)"></div>
                  <div class="min-w-0">
                    <div class="font-bold text-[13.5px] flex items-center gap-1.5">
                      <span x-text="l.customer_name"></span>
                      <span x-show="l.temperature === 'hot'" title="Hot lead">🔥</span>
                      <span x-show="l.customer_id" class="cbadge" style="background:#d1fae5;color:#047857;padding:1px 6px">Customer</span>
                    </div>
                    <div class="text-[11.5px] cmuted flex items-center gap-1.5">
                      <span class="ctag" x-text="l.lead_code"></span>
                      <span x-text="l.business_name || l.business_type || ''"></span>
                    </div>
                    {{-- Follow-up steps at a glance --}}
                    <div class="seq-mini" @click.stop="toggleSeq(l)">
                      <template x-for="s in miniSteps(l)" :key="s.k">
                        <span :class="s.state" :title="s.title" x-text="s.k"></span>
                      </template>
                    </div>
                  </div>
                </div>
              </td>
              <td @click.stop>
                <div class="text-[12.5px] font-semibold" x-text="l.contact_no"></div>
                <div class="flex items-center gap-0.5 mt-0.5 -ml-1.5">
                  <a class="qa" :href="CRM.telLink(l.contact_no)" title="Call"><span x-html="CRM.icon('call')"></span></a>
                  <button class="qa wa" @click="waFollowup(l)" title="WhatsApp"><svg fill="currentColor" viewBox="0 0 24 24"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3 2.4 1 2.9.8 3.4.7.5-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1112 21.8zm0-21.6A11.8 11.8 0 001.8 17.9L.2 23.8l6-1.6A11.8 11.8 0 1012 .2z"/></svg></button>
                </div>
              </td>
              <td>
                <div class="text-[12.5px] font-semibold flex items-center gap-1.5" x-show="l.lead_source">
                  <span class="w-2 h-2 rounded-full" :style="'background:' + sourceColor(l.lead_source)"></span><span x-text="l.lead_source"></span>
                </div>
                <div class="text-[11.5px] cmuted" x-text="l.district || ''"></div>
              </td>
              <td>
                <div class="flex items-center gap-1.5 text-[12.5px] font-semibold" x-show="l.machine_type">
                  <span class="cmuted" x-html="CRM.machineIcon(l.machine_type)"></span><span x-text="CRM.MACHINES[l.machine_type]?.short"></span>
                </div>
                <div class="text-[11.5px] cmuted truncate" style="max-width:140px" x-text="l.interested_model || ''"></div>
              </td>
              <td><span class="cbadge" :style="CRM.badge(CRM.progress(l))"><span class="dot"></span><span x-text="CRM.progress(l).label"></span></span></td>
              <td>
                <template x-if="l.next_followup_at && !['won','lost'].includes(l.stage)">
                  <span class="fu-chip" :class="CRM.dueState(l.next_followup_at)">
                    <span x-text="CRM.relDay(l.next_followup_at)"></span><span class="opacity-70" x-text="CRM.time(l.next_followup_at)"></span>
                  </span>
                </template>
                <template x-if="!l.next_followup_at && !['won','lost'].includes(l.stage)">
                  <button class="fu-chip none hover:underline" @click.stop="openSchedule(l)">+ Schedule</button>
                </template>
              </td>
              <td>
                <div class="flex items-center gap-2" x-show="l.assignee">
                  <div class="cavatar xs" :style="{ background: CRM.repColor(l.assigned_to) }" x-text="CRM.initials(l.assignee?.name)"></div>
                  <span class="text-[12.5px]" x-text="l.assignee?.name"></span>
                </div>
                <span class="text-[12px] cmuted" x-show="!l.assignee">Unassigned</span>
              </td>
              <td class="text-right font-bold text-[13px] tabular-nums" x-text="Number(l.expected_value) ? CRM.moneyShort(l.expected_value) : '—'"></td>
              <td class="text-right" @click.stop>
                <div class="flex justify-end gap-0.5">
                  <button class="qa" title="Schedule follow-up" @click="openSchedule(l)" x-show="meta?.can?.manage"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg></button>
                  <button class="qa" title="Edit" @click="openLeadEdit(l)" x-show="meta?.can?.manage"><span x-html="CRM.icon('note')"></span></button>
                  <button class="qa" title="Delete" @click="remove(l)" x-show="meta?.can?.delete" style="--hover:#dc2626"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                </div>
              </td>
            </tr>
            {{-- ── Follow-up sequence (expanded) ── --}}
            <tr x-show="expanded[l.id]" class="seq-row">
              <td colspan="9" :style="'box-shadow:inset 3px 0 0 ' + (l.assigned_to ? CRM.repColor(l.assigned_to) : 'transparent')">
                <div x-show="!seq[l.id]" class="cskel" style="height:60px"></div>
                <template x-if="seq[l.id]">
                  <div class="seq-wrap">
                    <div class="seq-col">
                      <div class="seq-h">Follow-up steps</div>
                      <div class="seq-steps">
                        <template x-for="s in seqSteps(seq[l.id])" :key="s.label">
                          <div class="seq-step" :class="s.state">
                            <span class="d" x-html="CRM.icon(s.icon, 'w-3.5 h-3.5')"></span>
                            <div><div class="t" x-text="s.label"></div><div class="s" x-text="s.sub"></div></div>
                          </div>
                        </template>
                      </div>
                    </div>
                    <div class="seq-col flex-1">
                      <div class="seq-h">Follow-up sequence <span class="cmuted" x-text="'(' + seqFollowups(seq[l.id]).length + ')'"></span></div>
                      <div class="seq-chain">
                        <template x-for="(a, n) in seqFollowups(seq[l.id])" :key="a.id">
                          <div class="seq-fu" :class="a.completed_at ? 'done' : CRM.dueState(a.scheduled_at)">
                            <div class="n" x-text="'#' + (n + 1)"></div>
                            <div class="flex items-center gap-1.5 font-bold text-[12px]" :style="'color:' + CRM.type(a.type).color"><span x-html="CRM.icon(a.type, 'w-3.5 h-3.5')"></span><span x-text="CRM.type(a.type).label"></span></div>
                            <div class="text-[11.5px] font-semibold mt-0.5" x-text="CRM.dateShort(a.scheduled_at) + ' · ' + CRM.time(a.scheduled_at)"></div>
                            <div class="text-[11px] mt-0.5" :class="a.completed_at ? '' : 'cmuted'"
                                 x-text="a.completed_at ? '✓ ' + (CRM.OUTCOMES[a.outcome] ?? 'Done') : (CRM.dueState(a.scheduled_at) === 'overdue' ? '⚠ Overdue' : 'Pending · ' + CRM.relDay(a.scheduled_at))"></div>
                          </div>
                        </template>
                        <button class="seq-fu add" @click="openSchedule(l)" x-show="meta?.can?.manage && !['won','lost'].includes(l.stage)">+ Next<br>follow-up</button>
                        <div x-show="!seqFollowups(seq[l.id]).length" class="text-[12px] cmuted self-center px-2">No follow-ups yet.</div>
                      </div>
                    </div>
                  </div>
                </template>
              </td>
            </tr>
          </tbody>
          </template>
      </table>
    </div>
    <div class="cempty" x-show="!loading && !leads.length">
      <div class="art"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a4 4 0 11-8 0 4 4 0 018 0z"/></svg></div>
      <h4 x-text="hasFilters() ? 'No leads match these filters' : 'No leads yet'"></h4>
      <p class="text-[13px]" x-text="hasFilters() ? 'Try clearing a filter or two.' : 'Capture your first enquiry — it takes under a minute.'"></p>
      <button class="cbtn pri mt-4" @click="hasFilters() ? clearFilters() : openLeadCreate()" x-text="hasFilters() ? 'Clear filters' : 'New Lead'"></button>
    </div>
    <div class="flex items-center justify-between px-5 py-3" style="border-top:1px solid var(--c-line)" x-show="pg.total > 0">
      <div class="text-[12.5px] cmuted">Showing <b x-text="pg.from"></b>–<b x-text="pg.to"></b> of <b x-text="pg.total"></b> · Pipeline <b x-text="CRM.money(stats.pipeline_value)"></b></div>
      <div class="flex items-center gap-1">
        <select class="cin" style="width:auto;height:30px;font-size:12px" x-model.number="perPage" @change="reload()"><option>15</option><option>30</option><option>50</option><option>100</option></select>
        <button class="cbtn sm icon" :disabled="page <= 1" @click="page--; load()">‹</button>
        <span class="text-[12.5px] font-bold px-2" x-text="page + ' / ' + pg.last_page"></span>
        <button class="cbtn sm icon" :disabled="page >= pg.last_page" @click="page++; load()">›</button>
      </div>
    </div>
  </div>

  {{-- ═════════ BOARD ═════════ --}}
  <div x-show="view === 'board'" class="kb">
    <template x-for="s in CRM.STAGE_KEYS" :key="s">
      <div class="kb-col" :class="dragOver === s && 'over'"
           @dragover.prevent="dragOver = s" @dragleave="dragOver === s && (dragOver = null)" @drop.prevent="drop(s)">
        <div class="kb-hd">
          <span class="bar" :style="'background:' + CRM.stage(s).color"></span>
          <span class="t" x-text="CRM.stage(s).label"></span>
          <span class="c" x-text="col(s).length"></span>
        </div>
        <div class="kb-val" x-text="colValue(s) ? CRM.money(colValue(s)) : '\u00a0'"></div>
        <div class="kb-body">
          <template x-for="l in col(s)" :key="l.id">
            <div class="kb-card" draggable="true" :class="dragId === l.id && 'drag'" :style="l.assigned_to ? 'border-left:4px solid ' + CRM.repColor(l.assigned_to) : ''"
                 @dragstart="dragId = l.id; $event.dataTransfer.effectAllowed = 'move'" @dragend="dragId = null; dragOver = null" @click="go(l)">
              <div class="flex items-start gap-2">
                <div class="flex-1 min-w-0">
                  <div class="font-bold text-[13px] truncate" x-text="l.customer_name"></div>
                  <div class="text-[11.5px] cmuted truncate" x-text="l.business_name || l.district || l.contact_no"></div>
                </div>
                <span x-text="CRM.temp(l.temperature).emoji" :title="CRM.temp(l.temperature).label"></span>
              </div>
              <div class="flex items-center gap-1.5 mt-2 flex-wrap">
                <span class="ctag" x-text="l.lead_code"></span>
                <span class="cbadge" style="background:var(--c-soft);color:var(--c-ink2)" x-show="l.machine_type">
                  <span x-html="CRM.machineIcon(l.machine_type, 'w-3 h-3')"></span><span x-text="CRM.MACHINES[l.machine_type]?.short"></span>
                </span>
                <span class="text-[11.5px] font-bold ml-auto" x-show="Number(l.expected_value)" x-text="CRM.moneyShort(l.expected_value)"></span>
              </div>
              <div class="flex items-center justify-between mt-2.5 pt-2" style="border-top:1px dashed var(--c-line)">
                <span class="fu-chip" style="padding:2px 7px;font-size:11px" :class="l.next_followup_at ? CRM.dueState(l.next_followup_at) : 'none'"
                      x-text="l.next_followup_at ? CRM.relDay(l.next_followup_at) + ' · ' + CRM.time(l.next_followup_at) : (['won','lost'].includes(l.stage) ? CRM.ago(l.updated_at) : 'No follow-up')"></span>
                <div class="cavatar xs" x-show="l.assignee" :title="l.assignee?.name" :style="{ background: CRM.repColor(l.assigned_to) }" x-text="CRM.initials(l.assignee?.name)"></div>
              </div>
            </div>
          </template>
          <div x-show="!col(s).length" class="text-center text-[11.5px] cmuted py-6 rounded-xl" style="border:1.5px dashed var(--c-line)">Drop leads here</div>
        </div>
      </div>
    </template>
  </div>

  {{-- Lost reason dialog --}}
  <template x-teleport="body">
    <div class="crm" x-show="lost.open" x-cloak>
      <div class="cbackdrop" @click="lost.open = false"></div>
      <div class="cmodal-wrap" @click.self="lost.open = false">
        <form class="cmodal" style="max-width:420px" @submit.prevent="confirmLost()">
          <div class="cmodal-hd"><div class="text-[16px] font-extrabold">Why was this lead lost?</div></div>
          <div class="cmodal-bd space-y-3">
            <div class="cchips">
              <template x-for="r in lostReasons" :key="r"><button type="button" class="cchip" :class="lost.reason === r && 'on'" :style="lost.reason === r ? 'color:#dc2626;background:#fef2f2' : ''" @click="lost.reason = r" x-text="r"></button></template>
            </div>
            <input class="cin" x-model="lost.reason" placeholder="Or type a reason…" required>
          </div>
          <div class="cmodal-ft"><button type="button" class="cbtn" @click="lost.open = false">Cancel</button><button class="cbtn pri" style="background:#dc2626;box-shadow:none">Mark as Lost</button></div>
        </form>
      </div>
    </div>
  </template>

  @include('crm._lead-drawer')
  @include('crm._activity-modals')
</div>
@endsection

@push('scripts')
<script>
function leadsPage() {
  const qs = new URLSearchParams(location.search);
  return {
    meta: null, leads: [], board: [], stats: {}, loading: true, exporting: false,
    view: localStorage.getItem('crm_leads_view') || 'table',
    page: 1, perPage: 15, pg: { total: 0, from: 0, to: 0, last_page: 1 },
    showMore: !!(qs.get('district') || qs.get('machine_type')), activeQuick: qs.get('followup') || (qs.get('temperature') === 'hot' ? 'hot' : 'all'),
    f: { search: qs.get('search') || '', progress: qs.get('progress') || '', stage: qs.get('stage') || '', lead_source: qs.get('lead_source') || '', assigned_to: qs.get('assigned_to') || '',
         district: qs.get('district') || '', machine_type: qs.get('machine_type') || '', business_type: '', temperature: qs.get('temperature') || '', date_from: '', date_to: '',
         followup: qs.get('followup') || '', status: qs.get('status') || '', sort: qs.get('followup') ? 'followup' : 'latest' },
    quick: [
      { key: 'all', label: 'All leads', stat: 'total' },
      { key: 'today', label: 'Due today', stat: 'due_today' },
      { key: 'overdue', label: 'Overdue', stat: 'overdue', red: true },
      { key: 'none', label: 'No follow-up' },
      { key: 'hot', label: '🔥 Hot' },
      { key: 'won', label: 'Won', stat: 'won' },
    ],
    dragId: null, dragOver: null, expanded: {}, seq: {},
    lost: { open: false, lead: null, reason: '' },
    lostReasons: ['Price too high', 'Bought elsewhere', 'Not interested', 'No budget', 'Unreachable', 'Postponed'],

    async init() {
      this.meta = await CRM.loadMeta();
      if (qs.get('new') === '1') this.openLeadCreate();
      await this.load();
    },
    reload() { this.page = 1; this.load(); },
    params(extra = {}) {
      const p = new URLSearchParams();
      Object.entries({ ...this.f, ...extra }).forEach(([k, v]) => { if (v !== '' && v != null) p.set(k, v); });
      return p;
    },
    async load() {
      this.loading = true;
      try {
        if (this.view === 'board') {
          const p = this.params({ view: 'board' }); p.delete('stage'); p.delete('status');
          this.board = (await apiFetch('/crm/leads?' + p).then(r => r.json())).leads ?? [];
        }
        // Always refresh the table query too — it carries the quick-filter counts.
        const d = await apiFetch('/crm/leads?' + this.params({ page: this.page, per_page: this.perPage })).then(r => r.json());
        this.leads = d.leads.data; this.stats = d.stats;
        this.pg = { total: d.leads.total, from: d.leads.from ?? 0, to: d.leads.to ?? 0, last_page: d.leads.last_page };
      } finally { this.loading = false; }
    },
    setView(v) { this.view = v; localStorage.setItem('crm_leads_view', v); this.load(); },
    applyQuick(key) {
      this.activeQuick = key;
      this.f.followup = ['today', 'overdue', 'none'].includes(key) ? key : '';
      this.f.temperature = key === 'hot' ? 'hot' : (this.f.temperature === 'hot' ? '' : this.f.temperature);
      this.f.status = key === 'won' ? 'won' : (['today', 'overdue', 'none', 'hot'].includes(key) ? 'open' : '');
      if (this.f.followup) this.f.sort = 'followup';
      this.reload();
    },
    moreCount() { return ['district', 'machine_type', 'business_type', 'temperature', 'date_from', 'date_to'].filter(k => this.f[k]).length; },
    hasFilters() { return this.moreCount() || this.f.search || this.f.progress || this.f.stage || this.f.lead_source || this.f.assigned_to || this.f.followup || this.f.status; },
    clearFilters() {
      Object.keys(this.f).forEach(k => { if (k !== 'sort') this.f[k] = ''; });
      this.activeQuick = 'all'; history.replaceState(null, '', location.pathname); this.reload();
    },
    // ── Follow-up sequence under each customer ──
    async toggleSeq(l) {
      this.expanded = { ...this.expanded, [l.id]: !this.expanded[l.id] };
      if (this.expanded[l.id]) {
        const full = await apiFetch('/crm/leads/' + l.id).then(r => r.json());
        this.seq = { ...this.seq, [l.id]: full };
      }
    },
    /** B·Q·M·D badges — done (green), next to do (indigo), not needed (faded). */
    miniSteps(l) {
      const meetingDone = !!l.meeting_done;  // the meeting follow-up was actually marked done
      const steps = [
        { k: 'B', title: 'Brochure', ok: !!l.brochure_sent_at },
        { k: 'Q', title: 'Quotation', ok: !!l.quotation_sent_at },
        { k: 'M', title: 'Meeting', ok: !!meetingDone, sched: !!l.meeting_at },
        { k: 'D', title: 'Demonstration', ok: !!l.demo_done_at, na: !l.demo_required },
      ];
      let nextSet = false;
      return steps.map(s => {
        let state = s.ok ? 'ok' : s.na ? 'na' : '';
        if (!s.ok && !s.na && !nextSet) { state = 'next'; nextSet = true; }
        const when = s.ok ? 'done' : s.na ? 'if needed' : s.sched ? 'scheduled' : 'pending';
        return { k: s.k, state, title: s.title + ' — ' + when };
      });
    },
    seqSteps(l) {
      const meetingDone = !!l.meeting_done;  // the meeting follow-up was actually marked done
      return [
        { label: 'Brochure', icon: 'brochure', state: l.brochure_sent_at ? 'ok' : '', sub: l.brochure_sent_at ? 'Sent ' + CRM.dateShort(l.brochure_sent_at) : 'Not sent' },
        { label: 'Quotation', icon: 'quotation', state: l.quotation_sent_at ? 'ok' : '', sub: l.quotation_sent_at ? 'Sent ' + CRM.dateShort(l.quotation_sent_at) : (l.quotations?.length ? l.quotations.length + ' draft' : 'Not sent') },
        { label: 'Meeting', icon: 'meeting', state: meetingDone ? 'ok' : '', sub: l.meeting_at ? CRM.dateShort(l.meeting_at) + ', ' + CRM.time(l.meeting_at) : 'Not scheduled' },
        { label: 'Demonstration', icon: 'demo', state: l.demo_done_at ? 'ok' : l.demo_required ? '' : 'na', sub: l.demo_done_at ? 'Done ' + CRM.dateShort(l.demo_done_at) : l.demo_at ? CRM.dateShort(l.demo_at) : l.demo_required ? 'Required' : 'If needed' },
      ];
    },
    seqFollowups(l) {
      return (l.activities ?? []).filter(a => !a.is_system && a.type !== 'note')
        .sort((a, b) => new Date(a.scheduled_at) - new Date(b.scheduled_at));
    },
    sourceColor(name) { return (this.meta?.lead_sources ?? []).find(s => s.name === name)?.color ?? '#94a3b8'; },
    go(l) { location.href = BASE + '/crm/leads/' + l.id; },
    col(s) { return this.board.filter(l => l.stage === s); },
    colValue(s) { return this.col(s).reduce((a, l) => a + Number(l.expected_value || 0), 0); },

    async drop(stage) {
      const lead = this.board.find(l => l.id === this.dragId);
      this.dragOver = null;
      if (!lead || lead.stage === stage) return;
      if (stage === 'lost') { this.lost = { open: true, lead, reason: '' }; return; }
      await this.moveStage(lead, stage);
    },
    async moveStage(lead, stage, lost_reason = null) {
      const prev = lead.stage; lead.stage = stage;   // optimistic
      try {
        await apiFetch('/crm/leads/' + lead.id + '/stage', { method: 'PATCH', body: JSON.stringify({ stage, lost_reason }) });
        toast(stage === 'won' ? '🎉 Deal won — ' + lead.customer_name : 'Moved to ' + CRM.stage(stage).label);
        this.load();
      } catch (e) { lead.stage = prev; toast(e.message, 'error'); }
    },
    async confirmLost() { this.lost.open = false; await this.moveStage(this.lost.lead, 'lost', this.lost.reason); },

    async remove(l) {
      if (!confirm(`Delete lead ${l.lead_code} — ${l.customer_name}? Its follow-ups and quotations go with it.`)) return;
      await apiFetch('/crm/leads/' + l.id, { method: 'DELETE' });
      toast('Lead deleted'); this.load();
    },
    async exportCsv() {
      this.exporting = true;
      try {
        const d = await apiFetch('/crm/leads?' + this.params({ per_page: 1000 })).then(r => r.json());
        exportCSV('crm_leads', ['Lead ID', 'Date', 'Customer', 'Business', 'Contact No', 'WhatsApp', 'Email', 'Address', 'City', 'District', 'Business Type',
          'Lead Source', 'Source Detail', 'Machine Type', 'Interested Model', 'Temperature', 'Status', 'Pipeline Stage', 'Expected Value', 'Sales Person',
          'Brochure Sent', 'Quotation Sent', 'Meeting', 'Demo', 'Next Follow-up', 'Remarks'],
          d.leads.data.map(l => [l.lead_code, l.lead_date, l.customer_name, l.business_name, l.contact_no, l.whatsapp_no, l.email, l.address, l.city, l.district,
            l.business_type, l.lead_source, l.source_detail, CRM.MACHINES[l.machine_type]?.label ?? '', l.interested_model, l.temperature, CRM.progress(l).label, CRM.stage(l.stage).label,
            l.expected_value, l.assignee?.name ?? '', l.brochure_sent_at ? CRM.dateTime(l.brochure_sent_at) : '', l.quotation_sent_at ? CRM.dateTime(l.quotation_sent_at) : '',
            l.meeting_at ? CRM.dateTime(l.meeting_at) : '', l.demo_at ? CRM.dateTime(l.demo_at) : '', l.next_followup_at ? CRM.dateTime(l.next_followup_at) : '', l.remarks]));
        if (d.leads.total > 1000) toast('Exported the first 1,000 leads — narrow the filters for the rest.', 'warning');
      } finally { this.exporting = false; }
    },
    onLeadSaved(lead, wasNew) { if (wasNew) location.href = BASE + '/crm/leads/' + lead.id; else this.load(); },
    onActivityChanged() {
      this.load();
      Object.keys(this.expanded).filter(id => this.expanded[id]).forEach(id => apiFetch('/crm/leads/' + id).then(r => r.json()).then(full => this.seq = { ...this.seq, [id]: full }));
    },
  };
}
</script>
@endpush
