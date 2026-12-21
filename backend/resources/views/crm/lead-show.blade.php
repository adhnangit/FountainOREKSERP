@extends('layouts.app')
@section('title', 'CRM · Lead')
@section('page-title', 'CRM — Lead')
@section('page-desc', 'Customer profile, follow-up steps and full activity history')

@section('content')
@include('crm._shared')
<style>
  .lh-act { display:flex; flex-direction:column; align-items:center; gap:5px; min-width:72px; padding:10px 8px; border-radius:14px; background:rgba(255,255,255,.08); border:1px solid rgba(255,255,255,.12); color:#fff; font-size:11.5px; font-weight:700; cursor:pointer; text-decoration:none; transition:all .18s; backdrop-filter:blur(6px); }
  .lh-act:hover { background:rgba(255,255,255,.16); transform:translateY(-2px); }
  .lh-act svg { width:19px; height:19px; }
  .lh-act.wa { background:rgba(22,163,74,.85); border-color:rgba(255,255,255,.2); }
  .lh-meta { display:inline-flex; align-items:center; gap:6px; padding:4px 10px; border-radius:99px; background:rgba(255,255,255,.1); border:1px solid rgba(255,255,255,.12); font-size:11.5px; font-weight:650; color:#e0e7ff; }

  /* Pipeline stepper */
  .pipe { display:flex; gap:4px; overflow-x:auto; padding:4px; }
  .pipe button { flex:1; min-width:96px; position:relative; padding:10px 8px 10px 16px; font-size:11.5px; font-weight:750; border:none; cursor:pointer; color:var(--c-ink3); background:var(--c-soft); clip-path:polygon(0 0,calc(100% - 10px) 0,100% 50%,calc(100% - 10px) 100%,0 100%,10px 50%); transition:all .18s; white-space:nowrap; }
  .pipe button:first-child { clip-path:polygon(0 0,calc(100% - 10px) 0,100% 50%,calc(100% - 10px) 100%,0 100%); border-radius:10px 0 0 10px; padding-left:12px; }
  .pipe button.done { background:#e0e7ff; color:#4338ca; }
  .pipe button.cur { background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; }
  .pipe button:hover:not(.cur) { filter:brightness(.96); }
  .dark .pipe button.done { background:rgba(99,102,241,.22); color:#c7d2fe; }

  /* Follow-up steps */
  .step { display:flex; gap:14px; padding:16px 20px; position:relative; }
  .step + .step { border-top:1px solid var(--c-line); }
  .step-dot { width:38px; height:38px; border-radius:12px; display:flex; align-items:center; justify-content:center; flex-shrink:0; border:2px solid var(--c-line); color:var(--c-ink3); background:var(--c-card); transition:all .2s; }
  .step-dot svg { width:18px; height:18px; }
  .step.ok .step-dot { background:#059669; border-color:#059669; color:#fff; box-shadow:0 4px 12px rgba(5,150,105,.3); }
  .step.pending .step-dot { border-color:#a5b4fc; color:#4f46e5; background:#eef2ff; }
  .step.skip .step-dot { opacity:.5; }
  .step-t { font-size:13.5px; font-weight:800; display:flex; align-items:center; gap:8px; flex-wrap:wrap; }
  .step-d { font-size:12.5px; color:var(--c-ink2); margin-top:3px; line-height:1.5; }

  /* Timeline */
  .tl { position:relative; padding-left:26px; }
  .tl::before { content:''; position:absolute; left:13px; top:6px; bottom:6px; width:2px; background:var(--c-line); border-radius:2px; }
  .tl-item { position:relative; padding:0 0 18px 18px; }
  .tl-item:last-child { padding-bottom:0; }
  .tl-ic { position:absolute; left:-26px; top:0; width:28px; height:28px; border-radius:9px; display:flex; align-items:center; justify-content:center; border:3px solid var(--c-card); }
  .tl-ic svg { width:13px; height:13px; }
  .tl-item.sys .tl-ic { width:20px; height:20px; left:-22px; top:3px; border-width:2px; border-radius:50%; }
  .tl-item.sys .tl-ic svg { width:10px; height:10px; }

  .kv { display:grid; grid-template-columns:auto 1fr; gap:10px 14px; font-size:13px; }
  .kv dt { color:var(--c-ink3); font-weight:600; font-size:12px; display:flex; align-items:center; gap:6px; white-space:nowrap; }
  .kv dd { font-weight:600; text-align:right; word-break:break-word; }
  .ftab { padding:5px 10px; border-radius:8px; font-size:12px; font-weight:700; color:var(--c-ink3); cursor:pointer; border:none; background:transparent; }
  .ftab.on { background:var(--c-soft); color:var(--c-ink); }
  .menu { position:absolute; right:0; top:calc(100% + 6px); min-width:220px; background:var(--c-card); border:1px solid var(--c-line); border-radius:14px; box-shadow:var(--sh-2); padding:6px; z-index:30; }
  .menu button, .menu a { display:flex; width:100%; align-items:center; gap:10px; padding:9px 11px; border-radius:9px; font-size:13px; font-weight:600; color:var(--c-ink); text-align:left; border:none; background:transparent; cursor:pointer; text-decoration:none; }
  .menu button:hover, .menu a:hover { background:var(--c-soft); }
  .menu svg { width:16px; height:16px; color:var(--c-ink3); }
</style>

<div class="crm" x-data="{ ...crmLeadFormMixin(), ...crmActivityMixin(), ...leadShowPage() }" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'leads'])

  <div x-show="!lead" class="space-y-4">
    <div class="cskel" style="height:180px;border-radius:22px"></div>
    <div class="grid lg:grid-cols-3 gap-4"><div class="cskel lg:col-span-2" style="height:380px"></div><div class="cskel" style="height:380px"></div></div>
  </div>

  <template x-if="lead">
  <div class="space-y-4">
    {{-- ═════ HERO ═════ --}}
    <div class="crm-hero">
      <div class="relative z-10 flex flex-col xl:flex-row xl:items-center gap-5">
        <div class="flex items-center gap-4 flex-1 min-w-0">
          <a href="{{ url('/crm/leads') }}" class="cx" style="color:#c7d2fe" title="Back to leads"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path d="M15 19l-7-7 7-7"/></svg></a>
          <div class="cavatar lg" :style="'background:' + CRM.avatar(lead.customer_name) + ';box-shadow:0 8px 24px rgba(0,0,0,.3)'" x-text="CRM.initials(lead.customer_name)"></div>
          <div class="min-w-0">
            <div class="flex items-center gap-2 flex-wrap">
              <h1 class="text-[22px] font-extrabold tracking-tight leading-tight" x-text="lead.customer_name"></h1>
              <span class="cbadge" :style="CRM.badge(progress())" title="Based on the follow-up steps actually completed"><span class="dot"></span><span x-text="progress().label"></span></span>
            </div>
            <div class="text-[13px] mt-0.5" style="color:#c7d2fe" x-text="[lead.business_name, lead.business_type].filter(Boolean).join(' · ') || 'Individual'"></div>
            <div class="flex flex-wrap gap-1.5 mt-2.5">
              <span class="lh-meta" style="font-family:ui-monospace,monospace" x-text="lead.lead_code"></span>
              <button class="lh-meta" @click="cycleTemp()" title="Click to change temperature"><span x-text="CRM.temp(lead.temperature).emoji"></span><span x-text="CRM.temp(lead.temperature).label"></span></button>
              <span class="lh-meta" x-show="lead.machine_type"><span x-html="CRM.machineIcon(lead.machine_type, 'w-3.5 h-3.5')"></span><span x-text="CRM.MACHINES[lead.machine_type]?.label"></span></span>
              <span class="lh-meta" x-show="lead.lead_source"><span class="w-2 h-2 rounded-full" :style="'background:' + sourceColor(lead.lead_source)"></span><span x-text="lead.lead_source"></span></span>
              <span class="lh-meta" x-show="Number(lead.expected_value)" x-text="CRM.money(lead.expected_value)"></span>
              <span class="lh-meta" x-show="lead.assignee" style="padding-left:4px"><span class="cavatar xs" :style="'background:' + CRM.repColor(lead.assigned_to)" x-text="CRM.initials(lead.assignee?.name)"></span><span x-text="lead.assignee?.name"></span></span>
              <a class="lh-meta" style="background:rgba(16,185,129,.25)" x-show="lead.customer" :href="BASE + '/customers/' + lead.customer?.id" x-text="'✓ Customer ' + (lead.customer?.code ?? '')"></a>
            </div>
          </div>
        </div>
        <div class="flex gap-2 flex-wrap">
          <a class="lh-act" :href="CRM.telLink(lead.contact_no)"><span x-html="CRM.icon('call')"></span>Call</a>
          <button class="lh-act wa" @click="waFollowup(lead)"><svg fill="currentColor" viewBox="0 0 24 24"><path d="M17.5 14.4c-.3-.1-1.7-.8-2-.9-.3-.1-.5-.1-.7.1-.2.3-.8.9-.9 1.1-.2.2-.3.2-.6.1-.3-.1-1.2-.5-2.3-1.4-.9-.8-1.4-1.7-1.6-2-.2-.3 0-.5.1-.6l.4-.5c.2-.2.2-.3.3-.5.1-.2 0-.4 0-.5l-.9-2.2c-.2-.6-.5-.5-.7-.5h-.6c-.2 0-.5.1-.8.4-.3.3-1 1-1 2.4s1 2.8 1.2 3c.1.2 2 3.1 4.9 4.3 2.4 1 2.9.8 3.4.7.5-.1 1.7-.7 2-1.4.2-.7.2-1.2.2-1.4-.1-.1-.3-.2-.6-.3zM12 21.8c-1.8 0-3.5-.5-5-1.4l-.4-.2-3.7 1 1-3.6-.2-.4A9.8 9.8 0 1112 21.8zm0-21.6A11.8 11.8 0 001.8 17.9L.2 23.8l6-1.6A11.8 11.8 0 1012 .2z"/></svg>WhatsApp</button>
          <button class="lh-act" @click="openSchedule(lead)" x-show="can.manage"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18M12 14v4M10 16h4"/></svg>Follow-up</button>
          <button class="lh-act" @click="openLeadEdit(lead)" x-show="can.manage"><span x-html="CRM.icon('note')"></span>Edit</button>
          <div class="relative" x-data="{ m: false }" @click.outside="m = false">
            <button class="lh-act" @click="m = !m"><svg fill="currentColor" viewBox="0 0 24 24"><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/></svg>More</button>
            <div class="menu" x-show="m" x-transition>
              <button @click="m = false; openSchedule(lead, 'call', { mode: 'log', at: CRM.toLocalInput() })" x-show="can.manage"><span x-html="CRM.icon('call')"></span>Log a past interaction</button>
              <button @click="m = false; openSchedule(lead, 'note', { mode: 'note' })" x-show="can.manage"><span x-html="CRM.icon('note')"></span>Add note</button>
              <button @click="m = false; convert()" x-show="can.convert && !lead.customer_id"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M7.835 4.697a3.42 3.42 0 001.946-.806 3.42 3.42 0 014.438 0 3.42 3.42 0 001.946.806 3.42 3.42 0 013.138 3.138 3.42 3.42 0 00.806 1.946 3.42 3.42 0 010 4.438 3.42 3.42 0 00-.806 1.946 3.42 3.42 0 01-3.138 3.138 3.42 3.42 0 00-1.946.806 3.42 3.42 0 01-4.438 0 3.42 3.42 0 00-1.946-.806 3.42 3.42 0 01-3.138-3.138 3.42 3.42 0 00-.806-1.946 3.42 3.42 0 010-4.438 3.42 3.42 0 00.806-1.946 3.42 3.42 0 013.138-3.138z"/></svg>Convert to customer</button>
              <a :href="'mailto:' + lead.email" x-show="lead.email"><span x-html="CRM.icon('email')"></span>Email</a>
              <button @click="m = false; remove()" x-show="can.delete" style="color:#dc2626"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" style="color:#dc2626"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>Delete lead</button>
            </div>
          </div>
        </div>
      </div>
    </div>

    {{-- ═════ PIPELINE ═════ --}}
    <div class="crm-card p-2 flex flex-col md:flex-row md:items-center gap-2">
      <div class="pipe flex-1">
        <template x-for="(s, i) in CRM.OPEN_STAGES" :key="s">
          <button :class="stageIdx() > i ? 'done' : stageIdx() === i ? 'cur' : ''" @click="setStage(s)" :disabled="!can.manage" x-text="CRM.stage(s).label"></button>
        </template>
      </div>
      <div class="flex gap-2 px-2 md:px-0 md:pr-1">
        <button class="cbtn" :style="lead.stage === 'won' ? 'background:#059669;color:#fff;border-color:#059669' : 'color:#059669'" @click="setStage('won')" :disabled="!can.manage">🏆 Won</button>
        <button class="cbtn" :style="lead.stage === 'lost' ? 'background:#dc2626;color:#fff;border-color:#dc2626' : 'color:#dc2626'" @click="setStage('lost')" :disabled="!can.manage">Lost</button>
      </div>
    </div>
    <div class="cwarn" x-show="lead.stage === 'lost'" x-text="'Lost' + (lead.lost_reason ? ': ' + lead.lost_reason : '') + (lead.lost_at ? ' · ' + CRM.date(lead.lost_at) : '')"></div>
    <div x-show="lead.stage === 'won' && !lead.customer_id && can.convert" class="rounded-2xl p-4 flex items-center gap-3" style="background:linear-gradient(135deg,#ecfdf5,#d1fae5);border:1px solid #a7f3d0">
      <span class="text-[22px]">🎉</span>
      <div class="flex-1"><div class="font-extrabold text-[14px]" style="color:#065f46">Deal won!</div><div class="text-[12.5px]" style="color:#047857">Create a customer account so you can raise invoices for this buyer.</div></div>
      <button class="cbtn pri" style="background:#059669;box-shadow:none" @click="convert()">Convert to customer</button>
    </div>

    <div class="grid grid-cols-1 xl:grid-cols-3 gap-4">
      {{-- ═════ LEFT ═════ --}}
      <div class="xl:col-span-2 space-y-4">

        {{-- Follow-up steps --}}
        <div class="crm-card">
          <div class="crm-card-hd">
            <div>
              <div class="crm-card-title">Follow-up Steps</div>
              <div class="crm-card-sub" x-text="stepsDone() + ' of ' + stepsTotal() + ' completed'"></div>
            </div>
            <div class="w-40 h-2 rounded-full overflow-hidden" style="background:var(--c-soft)">
              <div class="h-full rounded-full transition-all duration-500" style="background:linear-gradient(90deg,#4f46e5,#10b981)" :style="'width:' + (stepsDone() / stepsTotal() * 100) + '%'"></div>
            </div>
          </div>

          {{-- 1 Brochure --}}
          <div class="step" :class="lead.brochure_sent_at ? 'ok' : 'pending'">
            <div class="step-dot" x-html="lead.brochure_sent_at ? checkSvg : CRM.icon('brochure')"></div>
            <div class="flex-1 min-w-0">
              <div class="step-t">Brochure sent to WhatsApp
                <span class="cbadge" style="background:#d1fae5;color:#047857" x-show="lead.brochure_sent_at" x-text="CRM.dateTime(lead.brochure_sent_at)"></span>
              </div>
              <div class="step-d" x-text="lead.brochure_sent_at ? 'The customer has received the product brochure.' : 'Share the product brochure on WhatsApp in one tap.'"></div>
            </div>
            <div class="flex gap-2 items-start" x-show="can.manage">
              <button class="cbtn wa sm" @click="brochureOpen = true"><span x-text="lead.brochure_sent_at ? 'Send again' : 'Send brochure'"></span></button>
              <button class="cbtn sm" x-show="!lead.brochure_sent_at" @click="step('brochure')" title="Already sent another way">Mark sent</button>
              <button class="cbtn sm ghost cmuted" x-show="lead.brochure_sent_at" @click="step('brochure', { undo: true })" title="Undo">↺</button>
            </div>
          </div>

          {{-- 2 Quotation --}}
          <div class="step" :class="lead.quotation_sent_at ? 'ok' : 'pending'">
            <div class="step-dot" x-html="lead.quotation_sent_at ? checkSvg : CRM.icon('quotation')"></div>
            <div class="flex-1 min-w-0">
              <div class="step-t">Quotation
                <span class="cbadge" style="background:#d1fae5;color:#047857" x-show="lead.quotation_sent_at" x-text="'Sent ' + CRM.dateTime(lead.quotation_sent_at)"></span>
              </div>
              <div class="step-d" x-show="!lead.quotations.length">Build a quotation from a predefined template with product images.</div>
              <div class="mt-2 space-y-1.5" x-show="lead.quotations.length">
                <template x-for="q in lead.quotations" :key="q.id">
                  <div class="flex items-center gap-2 p-2 pl-3 rounded-xl" style="background:var(--c-soft);border:1px solid var(--c-line)">
                    <span class="ctag" x-text="q.quotation_no"></span>
                    <span class="text-[12.5px] font-semibold truncate flex-1" x-text="q.title"></span>
                    <span class="text-[12.5px] font-extrabold tabular-nums" x-text="CRM.money(q.total)"></span>
                    <span class="cbadge" :style="qStatusStyle(q.status)" x-text="q.status"></span>
                    <a class="cbtn sm icon ghost" :href="q.share_url" target="_blank" title="View PDF"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></a>
                    <a class="cbtn sm icon ghost" :href="BASE + '/crm/quotations/' + q.id + '/edit'" title="Edit" x-show="can.manage"><span x-html="CRM.icon('note')"></span></a>
                    <button class="cbtn wa sm" @click="sendQuotation(q)" x-show="can.manage">Send</button>
                  </div>
                </template>
              </div>
            </div>
            <div class="flex gap-2 items-start" x-show="can.manage">
              <a class="cbtn pri sm" :href="BASE + '/crm/quotations/create?lead=' + lead.id">+ Quotation</a>
            </div>
          </div>

          {{-- 3 Meeting --}}
          <div class="step" :class="meetingDone() ? 'ok' : lead.meeting_at ? 'pending' : ''">
            <div class="step-dot" x-html="meetingDone() ? checkSvg : CRM.icon('meeting')"></div>
            <div class="flex-1 min-w-0">
              <div class="step-t">Meeting
                <template x-if="lead.meeting_at"><span class="cbadge" :style="CRM.badge(CRM.type('meeting'))" x-text="CRM.dateTime(lead.meeting_at)"></span></template>
                <template x-if="meetingDone()"><span class="cbadge" style="background:#d1fae5;color:#047857" x-text="'Done ' + CRM.date(meetingDone().completed_at)"></span></template>
              </div>
              <div class="step-d" x-text="!lead.meeting_at ? 'Online (Google Meet), in person or by phone — it lands on the calendar with a reminder.'
                : (meetingWhere() + ' · ' + CRM.relDay(lead.meeting_at)
                   + (!meetingDone() && new Date(lead.meeting_at) < new Date() ? ' · mark it done in the follow-up sequence below' : ''))"></div>
            </div>
            <div class="flex gap-2 items-start flex-wrap justify-end">
              <template x-if="meetingLink() && !meetingDone()">
                <a class="cbtn sm" :href="meetingLink()" target="_blank" rel="noopener" style="color:#4f46e5">🎥 Join</a>
              </template>
              <button class="cbtn sm wa" x-show="lead.meeting_at && !meetingDone()" @click="sendMeetingInvite()" title="Send the meeting time and link to the customer on WhatsApp">Send invite</button>
            </div>
            <div class="flex gap-2 items-start" x-show="can.manage">
              <button class="cbtn sm" :class="!lead.meeting_at && 'pri'" @click="openStep('meeting')" x-text="lead.meeting_at ? 'Reschedule' : 'Schedule meeting'"></button>
              <button class="cbtn sm ghost cmuted" x-show="lead.meeting_at" @click="confirm('Cancel this meeting?') && step('meeting', { undo: true })" title="Cancel meeting">✕</button>
            </div>
          </div>

          {{-- 4 Demonstration --}}
          <div class="step" :class="lead.demo_done_at ? 'ok' : lead.demo_required ? 'pending' : 'skip'">
            <div class="step-dot" x-html="lead.demo_done_at ? checkSvg : CRM.icon('demo')"></div>
            <div class="flex-1 min-w-0">
              <div class="step-t">Demonstration
                <span class="cbadge" style="background:var(--c-soft);color:var(--c-ink3)" x-show="!lead.demo_required">If needed</span>
                <template x-if="lead.demo_at && !lead.demo_done_at"><span class="cbadge" :style="CRM.badge(CRM.type('demo'))" x-text="CRM.dateTime(lead.demo_at)"></span></template>
                <span class="cbadge" style="background:#d1fae5;color:#047857" x-show="lead.demo_done_at" x-text="'Done ' + CRM.date(lead.demo_done_at)"></span>
              </div>
              <div class="step-d" x-show="!lead.demo_required">The customer visits our place to see the machine demonstrated.</div>
              <div class="step-d" x-show="lead.demo_required">
                <div x-show="lead.demo_location" x-text="'📍 ' + lead.demo_location"></div>
                <div x-show="lead.demo_arrangements" class="mt-1 p-2.5 rounded-lg text-[12px] whitespace-pre-line" style="background:#fdf4ff;color:#86198f;border:1px solid #f5d0fe" x-text="lead.demo_arrangements"></div>
                <div x-show="!lead.demo_at" class="cmuted">Demo required — date not set yet.</div>
              </div>
            </div>
            <div class="flex gap-2 items-start flex-wrap justify-end" x-show="can.manage">
              <button class="cbtn sm" :class="!lead.demo_required && 'pri'" @click="openStep('demo')" x-text="lead.demo_required ? 'Edit' : 'Arrange demo'"></button>
              <button class="cbtn sm" style="color:#059669" x-show="lead.demo_required && !lead.demo_done_at" @click="step('demo_done')">✓ Done</button>
              <button class="cbtn sm ghost cmuted" x-show="lead.demo_required" @click="step('demo', { undo: true })" title="Not needed">✕</button>
            </div>
          </div>
        </div>

        {{-- Upcoming follow-ups --}}
        <div class="crm-card">
          <div class="crm-card-hd">
            <div>
              <div class="crm-card-title">Follow-up Sequence
                <span class="cbadge" style="background:#d1fae5;color:#047857" x-text="sequence().filter(a => a.completed_at).length + ' done'"></span>
                <span class="cbadge" style="background:#eef2ff;color:#4338ca" x-show="pending().length" x-text="pending().length + ' pending'"></span>
              </div>
              <div class="crm-card-sub">Every call &amp; WhatsApp follow-up in order — you'll be notified on the day</div>
            </div>
            <button class="cbtn pri sm" @click="openSchedule(lead)" x-show="can.manage">+ Schedule</button>
          </div>
          <div class="p-2">
            <template x-for="(a, n) in sequence()" :key="a.id">
              <div class="cfu" :style="a.completed_at ? 'opacity:.82' : ''">
                <div class="relative">
                  <div class="cfu-ic" :style="CRM.badge(CRM.type(a.type))" x-html="CRM.icon(a.type)"></div>
                  <span class="absolute -top-1.5 -left-1.5 text-[9.5px] font-extrabold px-1.5 rounded-full text-white"
                        :style="'background:' + (a.completed_at ? '#059669' : CRM.dueState(a.scheduled_at) === 'overdue' ? '#dc2626' : '#4f46e5')" x-text="'#' + (n + 1)"></span>
                </div>
                <div class="flex-1 min-w-0">
                  <div class="text-[13px] font-bold flex items-center gap-2 flex-wrap">
                    <span x-text="CRM.type(a.type).label"></span>
                    <span class="cfu-time" x-show="!a.completed_at" :style="{ overdue: 'color:#dc2626', today: 'color:#d97706', upcoming: 'color:var(--c-ink3)' }[CRM.dueState(a.scheduled_at)]"
                          x-text="CRM.relDay(a.scheduled_at) + ' · ' + CRM.time(a.scheduled_at)"></span>
                    <span class="cfu-time cmuted" x-show="a.completed_at" x-text="CRM.dateShort(a.scheduled_at) + ' · ' + CRM.time(a.scheduled_at)"></span>
                    <span class="cbadge" style="background:#fee2e2;color:#b91c1c" x-show="!a.completed_at && CRM.dueState(a.scheduled_at) === 'overdue'">Overdue</span>
                    <span class="cbadge" style="background:#d1fae5;color:#047857" x-show="a.completed_at" x-text="'✓ ' + (CRM.OUTCOMES[a.outcome] ?? 'Done')"></span>
                  </div>
                  <div class="text-[12px] cmuted truncate" x-text="[a.result_notes || a.notes, a.assignee?.name].filter(Boolean).join(' · ')"></div>
                </div>
                <div class="flex gap-1" x-show="can.manage && a.completed_at"><button class="cbtn sm ghost cmuted" @click="reopenActivity(a)">Reopen</button></div>
                <div class="flex gap-1" x-show="can.manage && !a.completed_at">
                  <a class="cbtn sm icon" :href="CRM.telLink(lead.contact_no)" x-show="a.type === 'call'" title="Call now"><span x-html="CRM.icon('call')"></span></a>
                  <button class="cbtn sm icon" x-show="a.type === 'whatsapp'" @click="waFollowup(lead)" title="Open WhatsApp" style="color:#16a34a"><span x-html="CRM.icon('whatsapp')"></span></button>
                  <button class="cbtn sm" style="color:#059669" @click="openComplete({ ...a, lead })">✓ Done</button>
                  <button class="cbtn sm icon ghost" @click="openEditActivity(a, lead)" title="Reschedule"><span x-html="CRM.icon('note')"></span></button>
                  <button class="cbtn sm icon ghost cmuted" @click="deleteActivity(a)" title="Remove">✕</button>
                </div>
              </div>
            </template>
            <div x-show="!pending().length" class="text-center py-5" :style="sequence().length ? { borderTop: '1px dashed var(--c-line)', marginTop: '6px' } : {}">
              <div class="text-[13px] font-semibold" :class="['won','lost'].includes(lead.stage) ? 'cmuted' : ''" style="color:#d97706" x-text="['won','lost'].includes(lead.stage) ? 'Lead closed — no follow-ups needed.' : '⚠ No follow-up scheduled — this lead may go cold.'"></div>
              <button class="cbtn sm mt-3" @click="openSchedule(lead)" x-show="can.manage && !['won','lost'].includes(lead.stage)">Schedule one now</button>
            </div>
          </div>
        </div>

        {{-- Timeline --}}
        <div class="crm-card">
          <div class="crm-card-hd">
            <div class="crm-card-title">Activity Timeline</div>
            <div class="flex gap-1">
              <template x-for="t in [['all','All'],['contact','Contacts'],['note','Notes'],['system','System']]" :key="t[0]">
                <button class="ftab" :class="tlFilter === t[0] && 'on'" @click="tlFilter = t[0]" x-text="t[1]"></button>
              </template>
            </div>
          </div>
          <div class="p-5">
            <div class="tl">
              <template x-for="a in timeline()" :key="a.id">
                <div class="tl-item" :class="a.is_system && 'sys'">
                  <div class="tl-ic" :style="CRM.badge(CRM.type(a.type))" x-html="CRM.icon(a.type)"></div>
                  <template x-if="a.is_system">
                    <div class="text-[12.5px]" style="padding-top:3px"><span class="font-semibold" x-text="a.title"></span> <span class="cmuted" x-text="'· ' + (a.creator?.name ?? '') + ' · ' + CRM.ago(a.completed_at)"></span></div>
                  </template>
                  <template x-if="!a.is_system">
                    <div class="rounded-xl p-3" style="background:var(--c-soft);border:1px solid var(--c-line)">
                      <div class="flex items-center gap-2 flex-wrap">
                        <span class="text-[13px] font-bold" x-text="a.type === 'note' ? 'Note' : CRM.type(a.type).label + ' completed'"></span>
                        <span class="cbadge" style="background:#eef2ff;color:#4338ca" x-show="a.outcome" x-text="CRM.OUTCOMES[a.outcome] ?? a.outcome"></span>
                        <span class="text-[11.5px] cmuted ml-auto" x-text="CRM.dateTime(a.completed_at)"></span>
                      </div>
                      <div class="text-[13px] mt-1.5 whitespace-pre-line" x-show="a.result_notes" x-text="a.result_notes"></div>
                      <div class="text-[12.5px] mt-1 cmuted whitespace-pre-line" x-show="a.notes" x-text="(a.type !== 'note' ? 'Plan: ' : '') + a.notes"></div>
                      <div class="flex items-center justify-between mt-2">
                        <span class="text-[11.5px] cmuted" x-text="'by ' + ((a.completer ?? a.creator)?.name ?? '—')"></span>
                        <button class="text-[11.5px] cmuted hover:underline" x-show="can.manage && a.type !== 'note'" @click="reopenActivity(a)">Reopen</button>
                      </div>
                    </div>
                  </template>
                </div>
              </template>
            </div>
            <div x-show="!timeline().length" class="text-center text-[13px] cmuted py-4">Nothing here yet.</div>
          </div>
        </div>
      </div>

      {{-- ═════ RIGHT ═════ --}}
      <div class="space-y-4">
        <div class="crm-card">
          <div class="crm-card-hd"><div class="crm-card-title">Customer Details</div><button class="cbtn sm ghost" @click="openLeadEdit(lead)" x-show="can.manage">Edit</button></div>
          <dl class="kv p-5">
            <dt>Customer ID</dt><dd><span class="ctag" x-text="lead.lead_code"></span></dd>
            <dt>Name</dt><dd x-text="lead.customer_name"></dd>
            <dt>Contact No</dt><dd><a class="hover:underline" :href="CRM.telLink(lead.contact_no)" x-text="lead.contact_no"></a></dd>
            <dt>WhatsApp</dt><dd><button class="hover:underline" style="color:#16a34a" @click="waFollowup(lead)" x-text="lead.whatsapp_no || lead.contact_no"></button></dd>
            <template x-if="lead.email"><dt>Email</dt></template><template x-if="lead.email"><dd x-text="lead.email"></dd></template>
            <dt>Address</dt><dd x-text="lead.address || '—'"></dd>
            <dt>City</dt><dd x-text="lead.city || '—'"></dd>
            <dt>District</dt><dd x-text="lead.district || '—'"></dd>
            <dt>Business Type</dt><dd x-text="lead.business_type || '—'"></dd>
            <dt>Date</dt><dd x-text="CRM.date(lead.lead_date)"></dd>
          </dl>
        </div>

        <div class="crm-card">
          <div class="crm-card-hd"><div class="crm-card-title">Source &amp; Interest</div></div>
          <dl class="kv p-5">
            <dt>Lead Source</dt><dd x-text="lead.lead_source || '—'"></dd>
            <template x-if="lead.source_detail"><dt>Detail</dt></template><template x-if="lead.source_detail"><dd x-text="lead.source_detail"></dd></template>
            <dt>Machine Type</dt><dd x-text="CRM.MACHINES[lead.machine_type]?.label ?? '—'"></dd>
            <dt>Model / Notes</dt><dd x-text="lead.interested_model || '—'"></dd>
            <dt>Expected Value</dt><dd x-text="CRM.money(lead.expected_value)"></dd>
          </dl>
        </div>

        <div class="crm-card">
          <div class="crm-card-hd"><div class="crm-card-title">Ownership</div></div>
          <div class="p-5 space-y-4">
            <div>
              <div class="clbl">Assigned Sales Person</div>
              <select class="cin" :value="lead.assigned_to ?? ''" @change="reassign($event.target.value)" :disabled="!can.manage"
                      :style="lead.assigned_to ? 'border-left:4px solid ' + CRM.repColor(lead.assigned_to) : ''">
                <option value="">Unassigned</option>
                <template x-for="u in (meta?.users ?? []).filter(u => u.in_team || u.id === lead.assigned_to)" :key="u.id"><option :value="u.id" x-text="u.name" :selected="u.id === lead.assigned_to"></option></template>
              </select>
            </div>
            <dl class="kv">
              <dt>Created by</dt><dd x-text="lead.creator?.name ?? '—'"></dd>
              <dt>Created</dt><dd x-text="CRM.dateTime(lead.created_at)"></dd>
              <dt>Last contact</dt><dd x-text="lead.last_contacted_at ? CRM.ago(lead.last_contacted_at) : 'Never'"></dd>
            </dl>
          </div>
        </div>

        <div class="crm-card" x-show="lead.remarks">
          <div class="crm-card-hd"><div class="crm-card-title">Remarks</div></div>
          <div class="p-5 text-[13px] whitespace-pre-line leading-relaxed" x-text="lead.remarks"></div>
        </div>
      </div>
    </div>
  </div>
  </template>

  {{-- ═════ Brochure picker ═════ --}}
  <template x-teleport="body">
    <div class="crm" x-show="brochureOpen" x-cloak @keydown.escape.window="brochureOpen = false">
      <div class="cbackdrop" @click="brochureOpen = false"></div>
      <div class="cmodal-wrap" @click.self="brochureOpen = false">
        <div class="cmodal" x-show="brochureOpen" x-transition:enter="t-pop-enter" x-transition:enter-start="t-pop-from">
          <div class="cmodal-hd">
            <div><div class="text-[16px] font-extrabold">Send Brochure on WhatsApp</div><div class="text-[12.5px] cmuted" x-text="'To ' + (lead?.whatsapp_no || lead?.contact_no)"></div></div>
            <button class="cx" @click="brochureOpen = false"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg></button>
          </div>
          <div class="cmodal-bd space-y-2">
            <template x-for="b in sortedBrochures()" :key="b.id">
              <div class="flex items-center gap-3 p-3 rounded-2xl" style="border:1.5px solid var(--c-line)" :style="b.machine_type && b.machine_type === lead?.machine_type ? 'border-color:#a5b4fc;background:#eef2ff40' : ''">
                <div class="cfu-ic" style="background:#cffafe;color:#0891b2" x-html="CRM.icon('brochure')"></div>
                <div class="flex-1 min-w-0">
                  <div class="text-[13.5px] font-bold truncate" x-text="b.name"></div>
                  <div class="text-[11.5px] cmuted"><span x-text="b.machine_type ? CRM.MACHINES[b.machine_type].label : 'All machines'"></span><span x-show="b.machine_type && b.machine_type === lead?.machine_type" style="color:#4f46e5;font-weight:700"> · Recommended</span></div>
                </div>
                <a class="cbtn sm ghost" :href="b.share_url" target="_blank">Preview</a>
                <button class="cbtn wa sm" @click="sendBrochure(b)">Send</button>
              </div>
            </template>
            <div x-show="!(meta?.brochures ?? []).length" class="cempty" style="padding:30px 10px">
              <div class="art"><span x-html="CRM.icon('brochure', 'w-7 h-7')"></span></div>
              <h4>No brochures uploaded</h4>
              <p class="text-[12.5px]">Upload PDF brochures in CRM Settings to send them in one tap.</p>
              <a class="cbtn sm mt-3" href="{{ url('/crm/settings#brochures') }}" x-show="can.settings">Go to Settings</a>
            </div>
          </div>
        </div>
      </div>
    </div>
  </template>

  {{-- ═════ Meeting / Demo dialog ═════ --}}
  <template x-teleport="body">
    <div class="crm" x-show="st.open" x-cloak @keydown.escape.window="st.open = false">
      <div class="cbackdrop" @click="st.open = false"></div>
      <div class="cmodal-wrap" @click.self="st.open = false">
        <form class="cmodal" x-show="st.open" x-transition:enter="t-pop-enter" x-transition:enter-start="t-pop-from" @submit.prevent="saveStep()">
          <div class="cmodal-hd">
            <div class="flex items-center gap-3">
              <div class="cfu-ic" :style="CRM.badge(CRM.type(st.kind))" x-html="CRM.icon(st.kind)"></div>
              <div class="text-[16px] font-extrabold" x-text="st.kind === 'meeting' ? 'Schedule Meeting' : 'Arrange Demonstration'"></div>
            </div>
            <button type="button" class="cx" @click="st.open = false"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg></button>
          </div>
          <div class="cmodal-bd space-y-4">
            <div>
              <label class="clbl">Date &amp; time <span class="req" x-show="st.kind === 'meeting'">*</span></label>
              <input type="datetime-local" class="cin" x-model="st.at" :required="st.kind === 'meeting'">
              <div class="chint" x-show="st.kind === 'demo'">Leave empty if the date isn't fixed yet.</div>
            </div>
            {{-- Meeting: online (Google Meet) by default, or in person / phone --}}
            <template x-if="st.kind === 'meeting'">
              <div class="space-y-3">
                <div>
                  <label class="clbl">Meeting type</label>
                  <div class="cseg">
                    <template x-for="m in meetingModes" :key="m[0]">
                      <button type="button" :class="st.mode === m[0] && 'on'" @click="st.mode = m[0]; st.error = ''" x-text="m[1]"></button>
                    </template>
                  </div>
                </div>
                <div x-show="st.mode === 'online'">
                  <label class="clbl">Meeting link</label>
                  <input class="cin" x-model="st.link" placeholder="https://meet.google.com/abc-defg-hij" @input="st.error = ''">
                  <div class="flex flex-wrap items-center gap-x-3 gap-y-1 mt-1.5">
                    <a href="https://meet.google.com/new" target="_blank" rel="noopener" class="text-[11.5px] font-semibold hover:underline" style="color:#4f46e5">Create Google Meet ↗</a>
                    <span class="text-[11.5px] cmuted">Copy the link it gives you and paste it here — or add it later.</span>
                  </div>
                </div>
                <div x-show="st.mode === 'in_person'">
                  <label class="clbl">Location</label>
                  <input class="cin" x-model="st.location" placeholder="Our office, customer's shop…">
                  <div class="flex flex-wrap gap-x-4 mt-1.5">
                    <button type="button" class="text-[11.5px] font-semibold hover:underline" style="color:#4f46e5" x-show="st.location !== ourPlace()" @click="st.location = ourPlace()">Our place</button>
                    <button type="button" class="text-[11.5px] font-semibold hover:underline" style="color:#4f46e5" x-show="lead?.address && st.location !== customerPlace()" @click="st.location = customerPlace()">Use customer's address</button>
                  </div>
                </div>
                <div x-show="st.mode === 'phone'" class="chint">You'll call the customer on <b x-text="lead?.contact_no"></b>.</div>
                <div x-show="st.error" class="text-[12px] font-semibold" style="color:#dc2626" x-text="st.error"></div>
              </div>
            </template>
            {{-- Demonstration: at our place by default --}}
            <template x-if="st.kind === 'demo'">
              <div>
                <label class="clbl">Demo location</label>
                <input class="cin" x-model="st.location" :placeholder="meta?.company?.address || 'Our showroom'">
                <div class="flex flex-wrap gap-x-4 mt-1.5">
                  <button type="button" class="text-[11.5px] font-semibold hover:underline" style="color:#4f46e5" x-show="st.location !== ourPlace()" @click="st.location = ourPlace()">Our place</button>
                  <button type="button" class="text-[11.5px] font-semibold hover:underline" style="color:#4f46e5" x-show="lead?.address && st.location !== customerPlace()" @click="st.location = customerPlace()">Use customer's address</button>
                </div>
              </div>
            </template>
            <template x-if="st.kind === 'demo'">
              <div>
                <label class="clbl">Arrangements</label>
                <div class="cchips mb-2">
                  <template x-for="a in demoPresets" :key="a">
                    <button type="button" class="cchip" @click="st.arrangements = (st.arrangements ? st.arrangements.trimEnd() + '\n' : '') + '• ' + a" x-text="'+ ' + a"></button>
                  </template>
                </div>
                <textarea class="cin" rows="4" x-model="st.arrangements" placeholder="Machine ready, samples, technician, location sent to the customer…"></textarea>
              </div>
            </template>
          </div>
          <div class="cmodal-ft">
            <button type="button" class="cbtn" @click="st.open = false">Cancel</button>
            <button class="cbtn pri" :disabled="st.saving" x-text="st.saving ? 'Saving…' : 'Save'"></button>
          </div>
        </form>
      </div>
    </div>
  </template>

  {{-- Lost reason --}}
  <template x-teleport="body">
    <div class="crm" x-show="lostOpen" x-cloak>
      <div class="cbackdrop" @click="lostOpen = false"></div>
      <div class="cmodal-wrap" @click.self="lostOpen = false">
        <form class="cmodal" style="max-width:420px" @submit.prevent="lostOpen = false; setStage('lost', lostReason)">
          <div class="cmodal-hd"><div class="text-[16px] font-extrabold">Why was this lead lost?</div></div>
          <div class="cmodal-bd space-y-3">
            <div class="cchips"><template x-for="r in ['Price too high','Bought elsewhere','Not interested','No budget','Unreachable','Postponed']" :key="r">
              <button type="button" class="cchip" :class="lostReason === r && 'on'" :style="lostReason === r ? 'color:#dc2626;background:#fef2f2' : ''" @click="lostReason = r" x-text="r"></button></template></div>
            <input class="cin" x-model="lostReason" placeholder="Or type a reason…" required>
          </div>
          <div class="cmodal-ft"><button type="button" class="cbtn" @click="lostOpen = false">Cancel</button><button class="cbtn pri" style="background:#dc2626;box-shadow:none">Mark as Lost</button></div>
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
function leadShowPage() {
  const id = location.pathname.split('/').filter(Boolean).pop();
  return {
    meta: null, lead: null, can: {}, tlFilter: 'all',
    brochureOpen: false, lostOpen: false, lostReason: '',
    st: { open: false, kind: 'meeting', at: '', location: '', arrangements: '', saving: false },
    /** Demonstrations happen at our place — the company address from Company Settings. */
    ourPlace() { return this.meta?.company?.address || 'Our showroom'; },
    demoPresets: ['Demo machine ready & tested', 'Ingredients / samples ready', 'Technician present', 'Send location to customer', 'Brochures & price list'],
    checkSvg: '<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="3"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>',

    async init() {
      this.meta = await CRM.loadMeta();
      this.can = this.meta.can;
      await this.load();
    },
    async load() {
      try { this.lead = await apiFetch('/crm/leads/' + id).then(r => r.json()); }
      catch (e) { toast(e.message, 'error'); }
    },
    sourceColor(name) { return (this.meta?.lead_sources ?? []).find(s => s.name === name)?.color ?? '#94a3b8'; },
    stageIdx() { return CRM.OPEN_STAGES.indexOf(this.lead.stage); },
    sequence() { return (this.lead?.activities ?? []).filter(a => !a.is_system && a.type !== 'note').sort((a, b) => new Date(a.scheduled_at) - new Date(b.scheduled_at) || a.id - b.id); },
    pending() { return (this.lead?.activities ?? []).filter(a => !a.completed_at && !a.is_system).sort((a, b) => new Date(a.scheduled_at) - new Date(b.scheduled_at)); },
    timeline() {
      const done = (this.lead?.activities ?? []).filter(a => a.completed_at)
        .sort((a, b) => new Date(b.completed_at) - new Date(a.completed_at) || b.id - a.id);
      return done.filter(a => this.tlFilter === 'all' || (this.tlFilter === 'system' ? a.is_system : this.tlFilter === 'note' ? a.type === 'note' && !a.is_system : !a.is_system && a.type !== 'note'));
    },
    stepsTotal() { return this.lead?.demo_required ? 4 : 3; },
    stepsDone() {
      const l = this.lead; if (!l) return 0;
      return [l.brochure_sent_at, l.quotation_sent_at, this.meetingDone(), l.demo_required && l.demo_done_at].filter(Boolean).length;
    },
    /** The most recent meeting follow-up actually marked done, if any. */
    meetingDone() {
      return (this.lead?.activities ?? []).filter(a => a.type === 'meeting' && !a.is_system && a.completed_at)
        .sort((a, b) => new Date(b.completed_at) - new Date(a.completed_at))[0] ?? null;
    },
    /**
     * Status for the badge beside the customer's name: what has really happened,
     * read from the follow-up steps — not the pipeline stage someone clicked.
     * Won / Lost are outcomes, so those still come from the stage.
     */
    progress() {
      const l = this.lead;
      if (!l) return CRM.progress(null);
      return CRM.progress({
        ...l,
        meeting_done: !!this.meetingDone(),
        contacted: (l.activities ?? []).some(a => !a.is_system && a.completed_at && a.type !== 'note'),
      });
    },
    qStatusStyle(s) { return { draft: 'background:#f1f5f9;color:#475569', sent: 'background:#e0e7ff;color:#4338ca', accepted: 'background:#d1fae5;color:#047857', rejected: 'background:#fee2e2;color:#b91c1c' }[s]; },
    sortedBrochures() {
      const m = this.lead?.machine_type;
      return [...(this.meta?.brochures ?? [])].sort((a, b) => (b.machine_type === m) - (a.machine_type === m));
    },

    async step(step, extra = {}) {
      try {
        await apiFetch('/crm/leads/' + id + '/step', { method: 'POST', body: JSON.stringify({ step, ...extra }) });
        toast(extra.undo ? 'Step cleared' : 'Step updated');
        await this.load();
      } catch (e) { toast(e.message, 'error'); }
    },
    openStep(kind) {
      const l = this.lead;
      if (kind === 'meeting') {
        // The type is read back from what was saved: a web address = online, "Phone call" = phone.
        const loc = l.meeting_location ?? '', mode = this.meetingMode(loc);
        this.st = { open: true, kind, at: l.meeting_at ? CRM.toLocalInput(l.meeting_at) : CRM.suggestAt(2, 10), mode,
                    link: mode === 'online' ? loc : '', location: mode === 'in_person' ? loc : '', arrangements: '', error: '', saving: false };
      } else {
        this.st = { open: true, kind, at: l.demo_at ? CRM.toLocalInput(l.demo_at) : '', location: l.demo_location || this.ourPlace(), arrangements: l.demo_arrangements ?? '', error: '', saving: false };
      }
    },
    meetingModes: [['online', '🎥 Online'], ['in_person', '🤝 In person'], ['phone', '📞 Phone call']],
    meetingMode(loc) { return !loc || /^https?:\/\//i.test(loc) ? 'online' : loc === 'Phone call' ? 'phone' : 'in_person'; },
    customerPlace() { return [this.lead?.address, this.lead?.city].filter(Boolean).join(', '); },
    /** "🎥 Online meeting" / "📞 Phone call" / "📍 address" for the meeting step. */
    meetingWhere() {
      const loc = this.lead?.meeting_location ?? '', mode = this.meetingMode(loc);
      return mode === 'online' ? (loc ? '🎥 Online meeting' : '🎥 Online — link not added yet') : mode === 'phone' ? '📞 Phone call' : '📍 ' + loc;
    },
    meetingLink() { const loc = this.lead?.meeting_location ?? ''; return /^https?:\/\//i.test(loc) ? loc : null; },
    /** WhatsApp the customer the meeting time and the link (or place). */
    sendMeetingInvite() {
      const l = this.lead, v = this.waVars(l), link = this.meetingLink(), mode = this.meetingMode(l.meeting_location ?? '');
      const where = link ? 'Join here: ' + link : mode === 'phone' ? "I'll call you on this number." : 'Location: ' + l.meeting_location;
      const msg = `Hello ${v.name}, this is ${v.sales_person} from ${v.company}.\n\nOur meeting is on ${CRM.date(l.meeting_at)} at ${CRM.time(l.meeting_at)}.\n${where}\n\nSee you then!`;
      window.open(CRM.waLink(CRM.leadWa(l), msg), '_blank');
    },
    async saveStep() {
      let location = this.st.location || null;
      if (this.st.kind === 'meeting') {
        let link = (this.st.link ?? '').trim();
        if (link && !/^https?:\/\//i.test(link)) link = 'https://' + link;   // "meet.google.com/abc-…" → full link
        if (this.st.mode === 'online' && link && !/^https?:\/\/[^\s.]+\.[^\s]+$/i.test(link)) { this.st.error = 'That doesn\'t look like a meeting link.'; return; }
        location = this.st.mode === 'online' ? (link || null) : this.st.mode === 'phone' ? 'Phone call' : (this.st.location || null);
      }
      this.st.saving = true;
      const body = { step: this.st.kind, location };
      if (this.st.at) body.at = this.st.at;
      if (this.st.kind === 'demo') { body.demo_required = true; body.arrangements = this.st.arrangements || null; }
      await this.step(this.st.kind, body);
      this.st.saving = false; this.st.open = false;
    },
    sendBrochure(b) {
      const msg = CRM.fill(this.meta.whatsapp.crm_wa_brochure, this.waVars(this.lead, { link: b.share_url }));
      window.open(CRM.waLink(CRM.leadWa(this.lead), msg), '_blank');
      this.brochureOpen = false;
      apiFetch('/crm/leads/' + id + '/send-brochure', { method: 'POST', body: JSON.stringify({ brochure_id: b.id }) })
        .then(() => { toast('Brochure logged as sent'); this.load(); });
    },
    sendQuotation(q) {
      const msg = CRM.fill(this.meta.whatsapp.crm_wa_quotation, this.waVars(this.lead, {
        link: q.share_url, quotation_no: q.quotation_no, total: CRM.money(q.total), valid_until: q.valid_until ? CRM.date(q.valid_until) : '—' }));
      window.open(CRM.waLink(CRM.leadWa(this.lead), msg), '_blank');
      apiFetch('/crm/quotations/' + q.id + '/mark-sent', { method: 'POST' }).then(() => { toast('Quotation logged as sent'); this.load(); });
    },
    async setStage(stage, lost_reason = null) {
      if (stage === this.lead.stage) return;
      if (stage === 'lost' && !lost_reason) { this.lostReason = ''; this.lostOpen = true; return; }
      // Moving back past steps that are already done leaves the checklist and the stage disagreeing — ask first.
      const l = this.lead, order = CRM.STAGE_KEYS;
      const done = l.demo_done_at || l.demo_at ? ['demonstration', 'Demonstration']
        : l.meeting_at ? ['meeting_scheduled', 'Meeting']
        : l.quotation_sent_at ? ['quotation_sent', 'Quotation']
        : l.brochure_sent_at ? ['brochure_sent', 'Brochure'] : null;
      if (done && !['won', 'lost'].includes(stage) && order.indexOf(stage) < order.indexOf(done[0])
          && !confirm(`The "${done[1]}" step is already done for this lead.\n\nMove it back to "${CRM.stage(stage).label}" anyway?`)) return;
      try {
        await apiFetch('/crm/leads/' + id + '/stage', { method: 'PATCH', body: JSON.stringify({ stage, lost_reason }) });
        toast(stage === 'won' ? '🎉 Congratulations — deal won!' : 'Stage: ' + CRM.stage(stage).label);
        await this.load();
      } catch (e) { toast(e.message, 'error'); }
    },
    async cycleTemp() {
      if (!this.can.manage) return;
      const order = ['cold', 'warm', 'hot'];
      const next = order[(order.indexOf(this.lead.temperature) + 1) % 3];
      this.lead.temperature = next;
      await apiFetch('/crm/leads/' + id, { method: 'PUT', body: JSON.stringify({ temperature: next }) });
    },
    async reassign(uid) {
      await apiFetch('/crm/leads/' + id, { method: 'PUT', body: JSON.stringify({ assigned_to: uid || null }) });
      toast('Lead reassigned'); await this.load();
    },
    async convert() {
      if (!confirm(`Create a customer account for ${this.lead.business_name || this.lead.customer_name}? The lead will be marked as won.`)) return;
      try {
        const r = await apiFetch('/crm/leads/' + id + '/convert', { method: 'POST', body: JSON.stringify({}) }).then(r => r.json());
        toast('Customer ' + r.customer.code + ' created');
        await this.load();
      } catch (e) { toast(e.message, 'error'); }
    },
    async remove() {
      if (!confirm(`Delete lead ${this.lead.lead_code}? Its follow-ups and quotations go with it.`)) return;
      await apiFetch('/crm/leads/' + id, { method: 'DELETE' });
      location.href = BASE + '/crm/leads';
    },
    onLeadSaved() { this.load(); },
    onActivityChanged() { this.load(); },
  };
}
</script>
@endpush
