@extends('layouts.app')
@section('title', 'CRM')
@section('page-title', 'CRM')
@section('page-desc', 'Leads, follow-ups and sales pipeline at a glance')

@section('crm-actions')
  <a class="cbtn pri" href="{{ url('/crm/leads?new=1') }}" x-show="meta?.can?.manage">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg> New Lead
  </a>
@endsection

@section('content')
@include('crm._shared')
<style>
  .per { display:flex; gap:3px; padding:3px; border-radius:12px; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); }
  .per button { padding:6px 11px; border-radius:9px; font-size:12px; font-weight:700; color:#c7d2fe; border:none; background:transparent; cursor:pointer; white-space:nowrap; }
  .per button.on { background:#fff; color:#1e1b4b; }
  .hero-stat { padding:12px 16px; border-radius:16px; background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.1); min-width:120px; }
  .hero-stat .v { font-size:26px; font-weight:800; letter-spacing:-.03em; line-height:1; font-variant-numeric:tabular-nums; }
  .hero-stat .l { font-size:11px; font-weight:650; color:#a5b4fc; margin-top:5px; text-transform:uppercase; letter-spacing:.06em; }
  .hero-stat.warn { background:rgba(239,68,68,.18); border-color:rgba(252,165,165,.3); }

  .ag-tabs { display:flex; gap:4px; }
  .ag-tabs button { display:flex; align-items:center; gap:6px; padding:6px 11px; border-radius:9px; font-size:12.5px; font-weight:700; color:var(--c-ink3); background:transparent; border:none; cursor:pointer; }
  .ag-tabs button.on { background:var(--c-soft); color:var(--c-ink); }
  .ag-tabs .n { font-size:10.5px; padding:0 6px; border-radius:99px; background:var(--c-line); color:var(--c-ink2); font-weight:800; }
  .ag-tabs .n.red { background:#fee2e2; color:#b91c1c; }

  .fn-row { display:grid; grid-template-columns:118px 1fr 44px; align-items:center; gap:10px; padding:5px 0; }
  .fn-lbl { font-size:12px; font-weight:650; color:var(--c-ink2); white-space:nowrap; overflow:hidden; text-overflow:ellipsis; }
  .fn-track { height:22px; border-radius:6px; background:var(--c-soft); overflow:visible; }
  .fn-bar { height:100%; border-radius:4px 6px 6px 4px; min-width:4px; transition:width .6s cubic-bezier(.2,.8,.2,1); }
  .fn-n { font-size:12.5px; font-weight:800; text-align:right; font-variant-numeric:tabular-nums; }

  .tr-wrap { display:flex; align-items:flex-end; gap:14px; height:170px; padding:10px 4px 0; border-bottom:1px solid var(--c-line); }
  .tr-grp { flex:1; display:flex; align-items:flex-end; justify-content:center; gap:3px; height:100%; }
  .tr-bar { width:min(18px,40%); border-radius:4px 4px 0 0; min-height:2px; transition:height .6s cubic-bezier(.2,.8,.2,1); }
  .tr-lbls { display:flex; gap:14px; padding:6px 4px 0; }
  .tr-lbls div { flex:1; text-align:center; font-size:11px; font-weight:650; color:var(--c-ink3); }
  .lg-dot { width:10px; height:10px; border-radius:3px; display:inline-block; }

  .sm-tile { position:relative; overflow:hidden; display:block; border-radius:18px; padding:18px 18px 16px; color:#fff; text-decoration:none;
             background:linear-gradient(135deg,var(--a),var(--b)); box-shadow:0 10px 30px color-mix(in srgb, var(--a) 30%, transparent); transition:transform .18s, box-shadow .18s; }
  a.sm-tile:hover { transform:translateY(-3px); box-shadow:0 16px 36px color-mix(in srgb, var(--a) 38%, transparent); }
  .sm-tile::after { content:''; position:absolute; right:-30px; top:-30px; width:120px; height:120px; border-radius:50%; background:rgba(255,255,255,.1); }
  .sm-ic { width:38px; height:38px; border-radius:12px; background:rgba(255,255,255,.18); display:flex; align-items:center; justify-content:center; margin-bottom:12px; }
  .sm-ic svg { width:20px; height:20px; }
  .sm-l { font-size:11.5px; font-weight:700; text-transform:uppercase; letter-spacing:.07em; opacity:.85; }
  .sm-v { font-size:30px; font-weight:800; letter-spacing:-.03em; line-height:1.1; margin-top:2px; font-variant-numeric:tabular-nums; }
  .sm-h { font-size:12px; opacity:.9; margin-top:6px; }

  .mo-wrap { display:flex; align-items:flex-end; gap:8px; height:190px; border-bottom:1px solid var(--c-line); }
  .mo-col { flex:1; height:100%; display:flex; flex-direction:column; justify-content:flex-end; align-items:center; }
  .mo-val { font-size:11px; font-weight:800; color:var(--c-ink2); margin-bottom:4px; font-variant-numeric:tabular-nums; }
  .mo-bar { width:min(30px,80%); border-radius:4px 4px 0 0; min-height:2px; transition:height .6s cubic-bezier(.2,.8,.2,1); }
  .mo-lbls { display:flex; gap:8px; padding-top:6px; }
  .mo-lbls div { flex:1; text-align:center; font-size:11px; font-weight:650; color:var(--c-ink3); }
</style>

<div class="crm" x-data="{ ...crmActivityMixin(), ...crmDash() }" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'dashboard'])

  {{-- ═════ HERO ═════ --}}
  <div class="crm-hero mb-4">
    <div class="relative z-10 flex flex-col lg:flex-row lg:items-end gap-5">
      <div class="flex-1">
        <div class="text-[13px] font-semibold" style="color:#a5b4fc" x-text="todayLabel"></div>
        <h2 class="text-[26px] font-extrabold tracking-tight mt-1" x-text="greeting + ', ' + (meta?.me?.name?.split(' ')[0] ?? '') + ' 👋'"></h2>
        <p class="text-[14px] mt-1.5" style="color:#c7d2fe" x-html="headline()"></p>
        <div class="flex flex-wrap items-center gap-2 mt-4">
          <div class="per">
            <template x-for="p in periods" :key="p[0]"><button :class="period === p[0] && 'on'" @click="period = p[0]; load()" x-text="p[1]"></button></template>
          </div>
          <select x-show="meta?.can?.view_all" x-model="rep" @change="load(); loadAgenda()" class="cin" style="width:auto;height:34px;background:rgba(255,255,255,.08);border-color:rgba(255,255,255,.14);color:#fff">
            <option value="" style="color:#000">Whole team</option>
            <template x-for="u in meta?.users ?? []" :key="u.id"><option :value="u.id" x-text="u.name" style="color:#000"></option></template>
          </select>
        </div>
      </div>
      <div class="flex gap-2 flex-wrap">
        <a class="hero-stat" :href="BASE + '/crm/calendar'"><div class="v" x-text="agenda.counts?.today ?? '–'"></div><div class="l">Due today</div></a>
        <a class="hero-stat" :class="agenda.counts?.overdue > 0 && 'warn'" :href="BASE + '/crm/leads?followup=overdue'"><div class="v" x-text="agenda.counts?.overdue ?? '–'"></div><div class="l">Overdue</div></a>
        <a class="hero-stat" :href="BASE + '/crm/leads?status=open'"><div class="v" x-text="k.open_leads ?? '–'"></div><div class="l">Open leads</div></a>
      </div>
    </div>
  </div>

  {{-- ═════ INQUIRY SUMMARY (all-time + current month) ═════ --}}
  <div class="flex items-center gap-3 mb-2.5">
    <div class="text-[13px] font-extrabold tracking-tight">Inquiry Summary</div>
    <span class="cbadge" style="background:var(--c-pri-soft);color:#4338ca" x-text="s.month_label ?? ''"></span>
    <div class="flex-1 h-px" style="background:var(--c-line)"></div>
  </div>
  <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-3 mb-4">
    <a class="sm-tile" :href="BASE + '/crm/leads'" style="--a:#4f46e5;--b:#7c3aed">
      <div class="sm-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a4 4 0 11-8 0 4 4 0 018 0z"/></svg></div>
      <div class="sm-l">Total Inquiries</div>
      <div class="sm-v" x-text="fmtN(s.total_all)"></div>
      <div class="sm-h"><b x-text="fmtN(s.total_month)"></b> this month</div>
    </a>
    <a class="sm-tile" :href="BASE + '/crm/leads?machine_type=vehicle'" style="--a:#0369a1;--b:#0891b2">
      <div class="sm-ic" x-html="CRM.machineIcon('vehicle', 'w-5 h-5')"></div>
      <div class="sm-l">Vehicle Model Machines</div>
      <div class="sm-v" x-text="fmtN(s.vehicle_all)"></div>
      <div class="sm-h"><b x-text="fmtN(s.vehicle_month)"></b> this month</div>
    </a>
    <a class="sm-tile" :href="BASE + '/crm/leads?machine_type=shop'" style="--a:#b45309;--b:#d97706">
      <div class="sm-ic" x-html="CRM.machineIcon('shop', 'w-5 h-5')"></div>
      <div class="sm-l">Shop Model Machines</div>
      <div class="sm-v" x-text="fmtN(s.shop_all)"></div>
      <div class="sm-h"><b x-text="fmtN(s.shop_month)"></b> this month</div>
    </a>
    <div class="sm-tile" style="--a:#047857;--b:#10b981">
      <div class="sm-ic"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6"/></svg></div>
      <div class="sm-l">Positive Amount · This Month</div>
      <div class="sm-v" x-text="CRM.moneyShort(s.positive_amount)" :title="CRM.money(s.positive_amount)"></div>
      <div class="sm-h"><b x-text="fmtN(s.positive_count)"></b> positive inquiries · <b x-text="CRM.moneyShort(s.positive_won_amount)"></b> won</div>
    </div>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-5 gap-4 mb-4">
    {{-- District-wise --}}
    <div class="crm-card xl:col-span-2 flex flex-col">
      <div class="crm-card-hd">
        <div><div class="crm-card-title">District-wise Inquiries</div><div class="crm-card-sub">This month and all-time</div></div>
        <span class="text-[11.5px] cmuted font-semibold" x-text="(d.districtSummary ?? []).length + ' districts'"></span>
      </div>
      <div class="overflow-y-auto" style="max-height:300px">
        <table class="ctable">
          <thead><tr><th>District</th><th class="text-right">This month</th><th style="width:38%">All-time</th></tr></thead>
          <tbody>
            <template x-for="r in d.districtSummary ?? []" :key="r.district">
              <tr class="crow-link" @click="r.district !== 'Not set' && (location.href = BASE + '/crm/leads?district=' + encodeURIComponent(r.district))">
                <td class="font-semibold" :class="r.district === 'Not set' && 'cmuted'" x-text="r.district"></td>
                <td class="text-right">
                  <span class="font-extrabold tabular-nums" :style="r.month ? '' : 'color:var(--c-ink3)'" x-text="r.month"></span>
                </td>
                <td>
                  <div class="flex items-center gap-2">
                    <div class="flex-1 h-1.5 rounded-full" style="background:var(--c-soft)"><div class="h-full rounded-full" style="background:var(--s1)" :style="'width:' + (r.total / maxDistrict() * 100) + '%'"></div></div>
                    <span class="w-8 text-right font-bold tabular-nums text-[12.5px]" x-text="r.total"></span>
                  </div>
                </td>
              </tr>
            </template>
          </tbody>
        </table>
        <div x-show="!(d.districtSummary ?? []).length" class="text-center text-[12.5px] cmuted py-8">No inquiries yet.</div>
      </div>
    </div>

    {{-- Month-wise --}}
    <div class="crm-card xl:col-span-3">
      <div class="crm-card-hd">
        <div><div class="crm-card-title">Month-wise Inquiry Count</div><div class="crm-card-sub">Last 12 months</div></div>
        <span class="text-[12px] cmuted font-semibold" x-text="'Total ' + fmtN((d.monthly ?? []).reduce((a, m) => a + m.count, 0))"></span>
      </div>
      <div class="px-5 pt-6 pb-4">
        <div class="mo-wrap">
          <template x-for="(m, i) in d.monthly ?? []" :key="m.full">
            <div class="mo-col ctip" :data-tip="m.full + ': ' + m.count + ' inquiries'">
              <div class="mo-val" x-text="m.count || ''"></div>
              <div class="mo-bar" :style="`height:${monthPct(m.count)}%;background:${i === 11 ? 'var(--s1)' : 'color-mix(in srgb, var(--s1) 45%, transparent)'}`"></div>
            </div>
          </template>
        </div>
        <div class="mo-lbls"><template x-for="(m, i) in d.monthly ?? []" :key="m.full"><div :style="i === 11 ? 'color:var(--c-ink);font-weight:800' : ''" x-text="m.label"></div></template></div>
      </div>
    </div>
  </div>

  {{-- ═════ KPIs ═════ --}}
  <div class="flex items-center gap-3 mb-2.5">
    <div class="text-[13px] font-extrabold tracking-tight">Pipeline Performance</div>
    <span class="cbadge" style="background:var(--c-soft);color:var(--c-ink2)" x-text="periods.find(p => p[0] === period)[1]"></span>
    <div class="flex-1 h-px" style="background:var(--c-line)"></div>
  </div>
  <div class="crm-kpis mb-4">
    <template x-for="t in kpiTiles()" :key="t.l">
      <div class="crm-kpi" :class="t.alert && 'alert'">
        <div class="ic" :style="`background:${t.bg};color:${t.c}`" x-html="t.ic"></div>
        <div class="v" x-text="loading ? '·' : t.v"></div>
        <div class="l" x-text="t.l"></div>
        <div class="h" x-text="t.h"></div>
      </div>
    </template>
  </div>

  <div class="grid grid-cols-1 xl:grid-cols-5 gap-4 mb-4">
    {{-- Agenda --}}
    <div class="crm-card xl:col-span-3 flex flex-col">
      <div class="crm-card-hd">
        <div>
          <div class="crm-card-title">🔔 Follow-up Agenda</div>
          <div class="crm-card-sub" x-text="agenda.scope === 'all' ? 'Whole team' : 'Assigned to you'"></div>
        </div>
        <div class="ag-tabs">
          <button :class="agTab === 'overdue' && 'on'" @click="agTab = 'overdue'">Overdue <span class="n" :class="agenda.counts?.overdue && 'red'" x-text="agenda.counts?.overdue ?? 0"></span></button>
          <button :class="agTab === 'today' && 'on'" @click="agTab = 'today'">Today <span class="n" x-text="agenda.counts?.today ?? 0"></span></button>
          <button :class="agTab === 'upcoming' && 'on'" @click="agTab = 'upcoming'">Next 7 days <span class="n" x-text="agenda.counts?.upcoming ?? 0"></span></button>
        </div>
      </div>
      <div class="p-2 flex-1 overflow-y-auto" style="max-height:420px">
        <template x-for="a in agenda[agTab] ?? []" :key="a.id">
          <div class="cfu">
            <div class="cfu-ic" :style="CRM.badge(CRM.type(a.type))" x-html="CRM.icon(a.type)"></div>
            <a class="flex-1 min-w-0" :href="BASE + '/crm/leads/' + a.lead_id">
              <div class="text-[13.5px] font-bold truncate">
                <span x-text="a.lead?.customer_name"></span>
                <span class="cmuted font-semibold" x-show="a.lead?.business_name" x-text="'· ' + a.lead?.business_name"></span>
              </div>
              <div class="text-[12px] cmuted truncate">
                <span x-text="CRM.type(a.type).label"></span>
                <span x-text="a.notes ? '· ' + a.notes : ''"></span>
                <span x-show="agenda.scope === 'all' && a.assignee" x-text="'· ' + a.assignee?.name"></span>
              </div>
            </a>
            <div class="text-right mr-1">
              <div class="cfu-time" :style="agTab === 'overdue' ? 'color:#dc2626' : ''" x-text="agTab === 'today' ? CRM.time(a.scheduled_at) : CRM.relDay(a.scheduled_at)"></div>
              <div class="text-[11px] cmuted" x-show="agTab !== 'today'" x-text="CRM.time(a.scheduled_at)"></div>
            </div>
            <div class="flex gap-1">
              <a class="cbtn sm icon" :href="CRM.telLink(a.lead?.contact_no)" title="Call"><span x-html="CRM.icon('call')"></span></a>
              <button class="cbtn sm icon" style="color:#16a34a" @click="waFollowup(a.lead)" title="WhatsApp"><span x-html="CRM.icon('whatsapp')"></span></button>
              <button class="cbtn sm" style="color:#059669" @click="openComplete(a)" x-show="meta?.can?.manage">✓</button>
            </div>
          </div>
        </template>
        <div class="cempty" style="padding:44px 10px" x-show="!(agenda[agTab] ?? []).length">
          <div class="art" style="background:#d1fae5;color:#059669"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg></div>
          <h4 x-text="agTab === 'overdue' ? 'Nothing overdue' : agTab === 'today' ? 'No follow-ups today' : 'Nothing in the next 7 days'"></h4>
          <p class="text-[12.5px]">You're all caught up.</p>
        </div>
      </div>
    </div>

    {{-- Funnel --}}
    <div class="crm-card xl:col-span-2">
      <div class="crm-card-hd">
        <div><div class="crm-card-title">Sales Pipeline</div><div class="crm-card-sub">All leads by status — steps actually completed</div></div>
        <a class="cbtn sm ghost" href="{{ url('/crm/leads') }}" @click="localStorage.setItem('crm_leads_view','board')">Board →</a>
      </div>
      <div class="px-5 py-4">
        <template x-for="s in d.funnel ?? []" :key="s.key">
          <a class="fn-row ctip" :href="BASE + '/crm/leads?progress=' + s.key" :data-tip="s.label + ': ' + s.count + ' leads · ' + CRM.money(s.value)">
            <div class="fn-lbl" x-text="s.label"></div>
            <div class="fn-track"><div class="fn-bar" :style="`width:${funnelPct(s.count)}%;background:${s.key === 'won' ? '#059669' : s.key === 'lost' ? '#94a3b8' : 'var(--s1)'}`"></div></div>
            <div class="fn-n" x-text="s.count"></div>
          </a>
        </template>
      </div>
    </div>
  </div>

  <div class="grid grid-cols-1 lg:grid-cols-2 gap-4 mb-4">
    {{-- Sources --}}
    <div class="crm-card">
      <div class="crm-card-hd"><div><div class="crm-card-title">Lead Sources</div><div class="crm-card-sub">New leads in period · won</div></div></div>
      <div class="px-5 py-4 space-y-3">
        <template x-for="s in d.sources ?? []" :key="s.name">
          <div class="ctip" :data-tip="s.name + ': ' + s.count + ' leads, ' + s.won + ' won (' + (s.count ? Math.round(s.won / s.count * 100) : 0) + '%)'">
            <div class="flex items-center justify-between text-[12.5px] mb-1.5">
              <span class="font-bold flex items-center gap-2"><span class="lg-dot" :style="'background:' + s.color"></span><span x-text="s.name"></span></span>
              <span><b class="tabular-nums" x-text="s.count"></b> <span class="cmuted" x-text="'· ' + s.won + ' won'"></span></span>
            </div>
            <div class="h-2 rounded-full" style="background:var(--c-soft)"><div class="h-full rounded-full transition-all duration-700" :style="`width:${maxSource() ? s.count / maxSource() * 100 : 0}%;background:${s.color}`"></div></div>
          </div>
        </template>
        <div x-show="!(d.sources ?? []).length" class="text-center text-[13px] cmuted py-8">No leads in this period.</div>
      </div>
    </div>

    {{-- Trend --}}
    <div class="crm-card">
      <div class="crm-card-hd">
        <div><div class="crm-card-title">6-Month Trend</div><div class="crm-card-sub">Leads created vs won</div></div>
        <div class="flex gap-3 text-[11.5px] font-semibold cmuted">
          <span class="flex items-center gap-1.5"><span class="lg-dot" style="background:var(--s1)"></span>Created</span>
          <span class="flex items-center gap-1.5"><span class="lg-dot" style="background:var(--s3)"></span>Won</span>
        </div>
      </div>
      <div class="px-5 py-4">
        <div class="tr-wrap">
          <template x-for="m in d.trend ?? []" :key="m.label">
            <div class="tr-grp">
              <div class="tr-bar ctip" :data-tip="m.label + ' — created: ' + m.created" :style="`height:${trendPct(m.created)}%;background:var(--s1)`"></div>
              <div class="tr-bar ctip" :data-tip="m.label + ' — won: ' + m.won" :style="`height:${trendPct(m.won)}%;background:var(--s3)`"></div>
            </div>
          </template>
        </div>
        <div class="tr-lbls"><template x-for="m in d.trend ?? []" :key="m.label"><div x-text="m.label"></div></template></div>
      </div>
    </div>

  </div>

  <div class="grid grid-cols-1 xl:grid-cols-5 gap-4">
    {{-- Leaderboard --}}
    <div class="crm-card xl:col-span-3" x-show="(d.reps ?? []).length">
      <div class="crm-card-hd"><div><div class="crm-card-title">🏆 Sales Team</div><div class="crm-card-sub">Performance in period, ranked by won value</div></div></div>
      <div class="overflow-x-auto">
        <table class="ctable">
          <thead><tr><th>Sales person</th><th class="text-right">New</th><th class="text-right">Open</th><th class="text-right">Follow-ups</th><th class="text-right">Overdue</th><th class="text-right">Won</th><th class="text-right">Win rate</th><th class="text-right">Won value</th></tr></thead>
          <tbody>
            <template x-for="(r, i) in d.reps ?? []" :key="r.id">
              <tr class="crow-link" @click="location.href = BASE + '/crm/leads?assigned_to=' + r.id">
                <td><div class="flex items-center gap-2.5">
                  <span class="w-5 text-center text-[12px] font-extrabold" :style="i === 0 ? 'color:#d97706' : 'color:var(--c-ink3)'" x-text="i + 1"></span>
                  <div class="cavatar" :style="'background:' + CRM.repColor(r.id)" x-text="CRM.initials(r.name)"></div>
                  <span class="font-bold" x-text="r.name"></span></div></td>
                <td class="text-right tabular-nums" x-text="r.new"></td>
                <td class="text-right tabular-nums" x-text="r.open"></td>
                <td class="text-right tabular-nums" x-text="r.followups"></td>
                <td class="text-right tabular-nums"><span :class="r.overdue && 'cbadge'" :style="r.overdue ? 'background:#fee2e2;color:#b91c1c' : ''" x-text="r.overdue"></span></td>
                <td class="text-right tabular-nums font-bold" x-text="r.won"></td>
                <td class="text-right tabular-nums" x-text="r.win_rate === null ? '—' : r.win_rate + '%'"></td>
                <td class="text-right tabular-nums font-extrabold" x-text="CRM.moneyShort(r.won_value)"></td>
              </tr>
            </template>
          </tbody>
        </table>
      </div>
    </div>

    {{-- Hot & recent --}}
    <div class="space-y-4" :class="(d.reps ?? []).length ? 'xl:col-span-2' : 'xl:col-span-5 grid xl:grid-cols-2 gap-4 space-y-0'">
      <div class="crm-card">
        <div class="crm-card-hd"><div class="crm-card-title">🔥 Hot Leads</div><a class="cbtn sm ghost" href="{{ url('/crm/leads?temperature=hot') }}">All →</a></div>
        <div class="p-2">
          <template x-for="l in d.hot ?? []" :key="l.id">
            <a class="cfu" :href="BASE + '/crm/leads/' + l.id">
              <div class="cavatar" :style="'background:' + CRM.avatar(l.customer_name)" x-text="CRM.initials(l.customer_name)"></div>
              <div class="flex-1 min-w-0">
                <div class="text-[13px] font-bold truncate" x-text="l.customer_name"></div>
                <div class="text-[11.5px] cmuted truncate" x-text="CRM.progress(l).label + (l.next_followup_at ? ' · next ' + CRM.relDay(l.next_followup_at) : ' · no follow-up')"></div>
              </div>
              <div class="text-[12.5px] font-extrabold tabular-nums" x-text="Number(l.expected_value) ? CRM.moneyShort(l.expected_value) : ''"></div>
            </a>
          </template>
          <div x-show="!(d.hot ?? []).length" class="text-center text-[12.5px] cmuted py-6">No hot leads right now.</div>
        </div>
      </div>
      <div class="crm-card">
        <div class="crm-card-hd"><div class="crm-card-title">Latest Leads</div><a class="cbtn sm ghost" href="{{ url('/crm/leads') }}">All →</a></div>
        <div class="p-2">
          <template x-for="l in d.recent ?? []" :key="l.id">
            <a class="cfu" :href="BASE + '/crm/leads/' + l.id">
              <div class="cavatar" :style="'background:' + CRM.avatar(l.customer_name)" x-text="CRM.initials(l.customer_name)"></div>
              <div class="flex-1 min-w-0">
                <div class="text-[13px] font-bold truncate" x-text="l.customer_name"></div>
                <div class="text-[11.5px] cmuted truncate" x-text="[l.lead_source, l.district, l.assignee?.name].filter(Boolean).join(' · ')"></div>
              </div>
              <span class="cbadge" :style="CRM.badge(CRM.progress(l))" x-text="CRM.progress(l).label"></span>
            </a>
          </template>
          <div x-show="!(d.recent ?? []).length" class="text-center text-[12.5px] cmuted py-6">No leads yet.</div>
        </div>
      </div>
    </div>
  </div>

  @include('crm._activity-modals')
</div>
@endsection

@push('scripts')
<script>
function crmDash() {
  const h = new Date().getHours();
  return {
    meta: null, d: {}, k: {}, s: {}, agenda: { counts: {} }, loading: true,
    period: 'month', rep: '', agTab: 'today',
    periods: [['month', 'This month'], ['last', 'Last month'], ['quarter', 'This quarter'], ['year', 'This year']],
    greeting: h < 12 ? 'Good morning' : h < 17 ? 'Good afternoon' : 'Good evening',
    todayLabel: new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long', year: 'numeric' }),

    async init() {
      this.meta = await CRM.loadMeta();
      await Promise.all([this.load(), this.loadAgenda()]);
      if (!this.agenda.counts.today && this.agenda.counts.overdue) this.agTab = 'overdue';
    },
    range() {
      const n = new Date(), y = n.getFullYear(), m = n.getMonth();
      const r = { month: [new Date(y, m, 1), new Date(y, m + 1, 0)], last: [new Date(y, m - 1, 1), new Date(y, m, 0)],
                  quarter: [new Date(y, Math.floor(m / 3) * 3, 1), new Date(y, Math.floor(m / 3) * 3 + 3, 0)], year: [new Date(y, 0, 1), new Date(y, 11, 31)] }[this.period];
      return { from: toLocalISO(r[0]), to: toLocalISO(r[1]) };
    },
    async load() {
      this.loading = true;
      const p = new URLSearchParams(this.range()); if (this.rep) p.set('assigned_to', this.rep);
      try { this.d = await apiFetch('/crm/dashboard?' + p).then(r => r.json()); this.k = this.d.kpis; this.s = this.d.summary ?? {}; }
      finally { this.loading = false; }
    },
    async loadAgenda() {
      const a = await apiFetch('/crm/agenda?scope=' + (this.meta?.can?.view_all ? 'all' : 'mine')).then(r => r.json());
      if (this.rep) {
        // Narrow the team agenda to the chosen rep client-side (lists are capped server-side, counts recomputed here).
        ['overdue', 'today', 'upcoming'].forEach(k => { a[k] = a[k].filter(x => String(x.assigned_to ?? x.lead?.assigned_to) === String(this.rep)); a.counts[k] = a[k].length; });
      }
      this.agenda = a;
    },
    headline() {
      const c = this.agenda.counts ?? {};
      if (c.today == null) return '&nbsp;';
      if (!c.today && !c.overdue) return 'No follow-ups due today — a good day to chase new leads.';
      const parts = [];
      if (c.today) parts.push(`<b style="color:#fff">${c.today} follow-up${c.today > 1 ? 's' : ''}</b> due today`);
      if (c.overdue) parts.push(`<b style="color:#fca5a5">${c.overdue} overdue</b>`);
      return 'You have ' + parts.join(' and ') + '.';
    },
    kpiTiles() {
      const k = this.k;
      const svg = p => `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="${p}"/></svg>`;
      return [
        { l: 'New leads', v: k.new_leads ?? 0, h: 'in selected period', c: '#4f46e5', bg: '#eef2ff', ic: svg('M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z') },
        { l: 'Pipeline value', v: CRM.moneyShort(k.pipeline_value), h: (k.open_leads ?? 0) + ' open leads', c: '#0891b2', bg: '#cffafe', ic: svg('M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z') },
        { l: 'Deals won', v: k.won ?? 0, h: CRM.moneyShort(k.won_value) + ' closed', c: '#059669', bg: '#d1fae5', ic: svg('M5 13l4 4L19 7') },
        { l: 'Win rate', v: k.win_rate == null ? '—' : k.win_rate + '%', h: (k.won ?? 0) + ' won · ' + (k.lost ?? 0) + ' lost', c: '#d97706', bg: '#fef3c7', ic: svg('M13 7h8m0 0v8m0-8l-8 8-4-4-6 6') },
        { l: 'Follow-ups done', v: k.followups_done ?? 0, h: (k.quotations_sent ?? 0) + ' quotations sent', c: '#7c3aed', bg: '#ede9fe', ic: svg('M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z') },
        { l: 'Need attention', v: (k.overdue ?? 0) + (k.no_followup ?? 0), h: (k.overdue ?? 0) + ' overdue · ' + (k.no_followup ?? 0) + ' without follow-up', alert: (k.overdue ?? 0) > 0, c: '#dc2626', bg: '#fee2e2', ic: svg('M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z') },
      ];
    },
    fmtN(n) { return n == null ? '–' : Number(n).toLocaleString('en-LK'); },
    maxDistrict() { return Math.max(...(this.d.districtSummary ?? []).map(r => r.total), 1); },
    monthPct(n) { return n / Math.max(...(this.d.monthly ?? []).map(m => m.count), 1) * 100; },
    funnelPct(n) { const max = Math.max(...(this.d.funnel ?? []).map(s => s.count), 1); return n / max * 100; },
    maxSource() { return Math.max(...(this.d.sources ?? []).map(s => s.count), 0); },
    trendPct(n) { const max = Math.max(...(this.d.trend ?? []).flatMap(m => [m.created, m.won]), 1); return n / max * 100; },
    onActivityChanged() { this.loadAgenda(); this.load(); },
  };
}
</script>
@endpush
