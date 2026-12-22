{{-- Shared CRM design system + JS helpers. Include once per CRM page. --}}
@push('head')
<style>
  /* ── Tokens ── */
  .crm { --c-ink:#0f172a; --c-ink2:#475569; --c-ink3:#94a3b8; --c-line:#e8ecf4; --c-soft:#f6f8fc; --c-card:#fff;
         --c-pri:#4f46e5; --c-pri2:#6366f1; --c-pri-soft:#eef2ff; --c-ok:#059669; --c-warn:#d97706; --c-bad:#dc2626; --c-wa:#16a34a;
         --s1:#257de0; --s3:#00b894; --r-lg:18px; --r-md:12px; --sh-1:0 1px 2px rgba(15,23,42,.04),0 4px 16px rgba(15,23,42,.05);
         --sh-2:0 10px 40px rgba(15,23,42,.14); }
  .dark .crm { --c-ink:#f1f5f9; --c-ink2:#cbd5e1; --c-ink3:#64748b; --c-line:#2a3446; --c-soft:#141b2b; --c-card:#1b2335;
               --c-pri-soft:rgba(99,102,241,.14); --s1:#338ced; --s3:#00a888; --sh-1:0 1px 2px rgba(0,0,0,.3); }
  .crm { color:var(--c-ink); }
  .crm *::selection { background:#c7d2fe; }

  /* ── Sub navigation ── */
  .crm-nav { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:20px; }
  .crm-tabs { display:flex; gap:2px; padding:4px; border-radius:14px; background:var(--c-card); border:1px solid var(--c-line); box-shadow:var(--sh-1); overflow-x:auto; }
  .crm-tab { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px; font-size:13px; font-weight:600; color:var(--c-ink2); text-decoration:none; white-space:nowrap; transition:all .18s; }
  .crm-tab svg { width:15px; height:15px; opacity:.75; }
  .crm-tab:hover { background:var(--c-soft); color:var(--c-ink); }
  .crm-tab.on { background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; box-shadow:0 4px 14px rgba(79,70,229,.35); }
  .crm-tab.on svg { opacity:1; }
  .crm-tab .pill { font-size:10.5px; font-weight:800; padding:1px 7px; border-radius:99px; background:#ef4444; color:#fff; }

  /* ── Surfaces ── */
  .crm-card { background:var(--c-card); border:1px solid var(--c-line); border-radius:var(--r-lg); box-shadow:var(--sh-1); }
  .crm-card-hd { display:flex; align-items:center; justify-content:space-between; gap:10px; padding:16px 20px; border-bottom:1px solid var(--c-line); }
  .crm-card-title { font-size:14px; font-weight:750; letter-spacing:-.01em; display:flex; align-items:center; gap:8px; }
  .crm-card-sub { font-size:12px; color:var(--c-ink3); margin-top:1px; font-weight:500; }
  .crm-hero { position:relative; overflow:hidden; border-radius:22px; padding:24px 26px; color:#fff;
              background:radial-gradient(1200px 300px at 0% 0%,rgba(129,140,248,.55),transparent 60%),radial-gradient(800px 300px at 100% 100%,rgba(16,185,129,.35),transparent 60%),linear-gradient(135deg,#0b1024,#1e1b4b 55%,#0f172a); box-shadow:0 20px 50px rgba(30,27,75,.35); }
  .crm-hero::after { content:''; position:absolute; inset:0; background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1px); background-size:18px 18px; mask-image:linear-gradient(90deg,transparent,#000 70%); pointer-events:none; }

  /* ── KPI tiles ── */
  .crm-kpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(170px,1fr)); gap:12px; }
  .crm-kpi { background:var(--c-card); border:1px solid var(--c-line); border-radius:16px; padding:15px 16px; box-shadow:var(--sh-1); position:relative; overflow:hidden; transition:transform .18s, box-shadow .18s; }
  .crm-kpi:hover { transform:translateY(-2px); box-shadow:0 10px 26px rgba(15,23,42,.08); }
  .crm-kpi .ic { width:36px; height:36px; border-radius:11px; display:flex; align-items:center; justify-content:center; margin-bottom:10px; }
  .crm-kpi .ic svg { width:18px; height:18px; }
  .crm-kpi .v { font-size:24px; font-weight:800; letter-spacing:-.03em; line-height:1.05; font-variant-numeric:tabular-nums; }
  .crm-kpi .l { font-size:11px; font-weight:650; color:var(--c-ink3); text-transform:uppercase; letter-spacing:.06em; margin-top:4px; }
  .crm-kpi .h { font-size:11.5px; color:var(--c-ink2); margin-top:6px; }
  .crm-kpi.alert { border-color:#fecaca; background:linear-gradient(180deg,#fff5f5,var(--c-card)); }
  .dark .crm-kpi.alert { border-color:#7f1d1d; background:linear-gradient(180deg,rgba(127,29,29,.25),var(--c-card)); }

  /* ── Buttons & inputs ── */
  .cbtn { display:inline-flex; align-items:center; justify-content:center; gap:7px; height:36px; padding:0 14px; border-radius:10px; font-size:13px; font-weight:650; border:1px solid var(--c-line); background:var(--c-card); color:var(--c-ink); cursor:pointer; transition:all .15s; white-space:nowrap; text-decoration:none; }
  .cbtn:hover { border-color:#c7d2fe; background:var(--c-soft); }
  .cbtn svg { width:15px; height:15px; }
  .cbtn:disabled { opacity:.55; cursor:not-allowed; }
  .cbtn.pri { background:linear-gradient(135deg,#4f46e5,#6366f1); color:#fff; border-color:transparent; box-shadow:0 4px 14px rgba(79,70,229,.32); }
  .cbtn.pri:hover { filter:brightness(1.06); transform:translateY(-1px); }
  .cbtn.wa { background:#16a34a; color:#fff; border-color:transparent; box-shadow:0 4px 14px rgba(22,163,74,.28); }
  .cbtn.wa:hover { background:#15803d; }
  .cbtn.danger { color:#dc2626; }
  .cbtn.danger:hover { background:#fef2f2; border-color:#fecaca; }
  .cbtn.ghost { border-color:transparent; background:transparent; }
  .cbtn.sm { height:30px; padding:0 10px; font-size:12px; border-radius:8px; }
  .cbtn.icon { width:34px; padding:0; }
  .cbtn.sm.icon { width:30px; }
  .cin { width:100%; height:38px; padding:0 12px; border:1px solid var(--c-line); border-radius:10px; background:var(--c-card); color:var(--c-ink); font-size:13.5px; outline:none; transition:border-color .15s, box-shadow .15s; }
  textarea.cin { height:auto; padding:9px 12px; line-height:1.5; resize:vertical; }
  .cin:focus { border-color:#818cf8; box-shadow:0 0 0 4px rgba(99,102,241,.14); }
  select.cin { appearance:none; -webkit-appearance:none; padding-right:30px; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2394a3b8'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 9px center; background-size:15px; }
  .clbl { display:block; font-size:11px; font-weight:700; color:var(--c-ink2); margin-bottom:6px; letter-spacing:.02em; }
  .clbl .req { color:#ef4444; }
  .chint { font-size:11.5px; color:var(--c-ink3); margin-top:5px; }
  .csearch { position:relative; }
  .csearch svg { position:absolute; left:11px; top:50%; transform:translateY(-50%); width:15px; height:15px; color:var(--c-ink3); pointer-events:none; }
  .csearch .cin { padding-left:34px; }

  /* Segmented choice (machine type, temperature…) */
  .cseg { display:grid; grid-auto-flow:column; grid-auto-columns:1fr; gap:6px; }
  .cseg button { border:1.5px solid var(--c-line); background:var(--c-card); border-radius:11px; padding:9px 10px; font-size:12.5px; font-weight:650; color:var(--c-ink2); cursor:pointer; display:flex; align-items:center; justify-content:center; gap:7px; transition:all .15s; }
  .cseg button:hover { border-color:#c7d2fe; }
  .cseg button.on { border-color:#6366f1; background:var(--c-pri-soft); color:#4338ca; box-shadow:0 0 0 3px rgba(99,102,241,.12); }
  .dark .cseg button.on { color:#c7d2fe; }
  .cchips { display:flex; flex-wrap:wrap; gap:6px; }
  .cchip { border:1.5px solid var(--c-line); background:var(--c-card); border-radius:99px; padding:5px 12px; font-size:12px; font-weight:650; color:var(--c-ink2); cursor:pointer; display:inline-flex; align-items:center; gap:6px; transition:all .15s; }
  .cchip .dot { width:8px; height:8px; border-radius:50%; }
  .cchip.on { border-color:currentColor; }

  /* ── Badges & avatars ── */
  .cbadge { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:99px; font-size:11px; font-weight:700; white-space:nowrap; line-height:1.4; }
  .cbadge .dot { width:6px; height:6px; border-radius:50%; background:currentColor; }
  .cavatar { width:30px; height:30px; border-radius:10px; display:inline-flex; align-items:center; justify-content:center; font-size:11px; font-weight:800; color:#fff; flex-shrink:0; letter-spacing:.02em; }
  .cavatar.lg { width:54px; height:54px; border-radius:16px; font-size:18px; }
  .cavatar.xs { width:22px; height:22px; border-radius:7px; font-size:9px; }
  .cmuted { color:var(--c-ink3); }
  .ctag { font-size:10.5px; font-weight:700; color:var(--c-ink3); background:var(--c-soft); border:1px solid var(--c-line); padding:1px 7px; border-radius:6px; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; }

  /* ── Table ── */
  .ctable { width:100%; border-collapse:separate; border-spacing:0; }
  .ctable th { text-align:left; padding:11px 14px; font-size:10.5px; font-weight:750; text-transform:uppercase; letter-spacing:.07em; color:var(--c-ink3); background:var(--c-soft); border-bottom:1px solid var(--c-line); white-space:nowrap; position:sticky; top:0; z-index:1; }
  .ctable td { padding:12px 14px; border-bottom:1px solid var(--c-line); font-size:13px; vertical-align:middle; }
  .ctable tbody tr { transition:background .12s; }
  .ctable tbody tr:hover { background:rgba(99,102,241,.035); }
  .ctable tbody tr:last-child td { border-bottom:none; }
  .crow-link { cursor:pointer; }

  /* ── Drawer & modal ── */
  .cbackdrop { position:fixed; inset:0; z-index:60; background:rgba(15,23,42,.45); backdrop-filter:blur(3px); }
  .cdrawer { position:fixed; top:0; right:0; bottom:0; z-index:61; width:min(640px,100vw); background:var(--c-card); box-shadow:var(--sh-2); display:flex; flex-direction:column; }
  .cdrawer-hd { padding:18px 22px; border-bottom:1px solid var(--c-line); display:flex; align-items:center; justify-content:space-between; gap:12px; }
  .cdrawer-bd { flex:1; overflow-y:auto; padding:20px 22px 30px; }
  .cdrawer-ft { padding:14px 22px; border-top:1px solid var(--c-line); display:flex; justify-content:flex-end; gap:10px; background:var(--c-soft); }
  .cmodal-wrap { position:fixed; inset:0; z-index:62; display:flex; align-items:center; justify-content:center; padding:16px; }
  .cmodal { width:100%; max-width:520px; max-height:92vh; overflow-y:auto; background:var(--c-card); border-radius:20px; box-shadow:var(--sh-2); }
  .cmodal-hd { padding:18px 22px 6px; display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
  .cmodal-bd { padding:12px 22px 20px; }
  .cmodal-ft { padding:14px 22px; border-top:1px solid var(--c-line); display:flex; justify-content:flex-end; gap:10px; }
  .csection { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.09em; color:#6366f1; margin:22px 0 12px; display:flex; align-items:center; gap:10px; }
  .csection::after { content:''; flex:1; height:1px; background:var(--c-line); }
  .csection:first-child { margin-top:0; }
  .cx { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; color:var(--c-ink3); cursor:pointer; border:none; background:transparent; }
  .cx:hover { background:var(--c-soft); color:var(--c-ink); }
  .cerr { font-size:12.5px; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:10px; padding:9px 12px; }
  .cwarn { font-size:12.5px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:10px 12px; }
  .dark .cwarn { background:rgba(146,64,14,.18); border-color:#78350f; color:#fcd34d; }

  /* Transitions */
  .t-fade-enter { transition:opacity .2s ease; } .t-fade-from { opacity:0; }
  .t-slide-enter { transition:transform .28s cubic-bezier(.2,.8,.2,1), opacity .2s; } .t-slide-from { transform:translateX(40px); opacity:0; }
  .t-pop-enter { transition:transform .2s cubic-bezier(.2,.8,.2,1), opacity .15s; } .t-pop-from { transform:scale(.96) translateY(6px); opacity:0; }

  /* Empty & skeleton */
  .cempty { text-align:center; padding:56px 20px; color:var(--c-ink3); }
  .cempty .art { width:64px; height:64px; margin:0 auto 14px; border-radius:20px; display:flex; align-items:center; justify-content:center; background:var(--c-pri-soft); color:#6366f1; }
  .cempty .art svg { width:28px; height:28px; }
  .cempty h4 { font-size:15px; font-weight:750; color:var(--c-ink); margin-bottom:4px; }
  .cskel { background:linear-gradient(90deg,var(--c-soft) 0%,var(--c-line) 50%,var(--c-soft) 100%); background-size:200% 100%; animation:cskel 1.3s infinite; border-radius:8px; }
  @keyframes cskel { to { background-position:-200% 0; } }

  /* Follow-up list item */
  .cfu { display:flex; align-items:center; gap:12px; padding:11px 14px; border-radius:13px; transition:background .12s; }
  .cfu:hover { background:var(--c-soft); }
  .cfu-ic { width:36px; height:36px; border-radius:11px; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .cfu-ic svg { width:17px; height:17px; }
  .cfu-time { font-size:11.5px; font-weight:750; font-variant-numeric:tabular-nums; }

  /* Hover tooltip for HTML bar charts */
  .ctip { position:relative; }
  .ctip[data-tip]:hover::after { content:attr(data-tip); position:absolute; bottom:calc(100% + 8px); left:50%; transform:translateX(-50%); background:#0f172a; color:#fff; font-size:11.5px; font-weight:600; padding:6px 9px; border-radius:8px; white-space:pre; z-index:20; pointer-events:none; box-shadow:0 6px 20px rgba(0,0,0,.25); }

  @media (max-width:640px) { .crm-hero { padding:18px; border-radius:18px; } .cdrawer-bd { padding:16px; } }
  /* Product picker (quotation items) */
  .qb-pick { position:absolute; z-index:30; left:0; right:0; top:calc(100% + 4px); max-height:290px; overflow-y:auto; background:var(--c-card); border:1px solid var(--c-line); border-radius:12px; box-shadow:0 12px 32px rgba(15,23,42,.16); padding:4px; }
  .qb-pick-row { display:flex; align-items:center; gap:12px; width:100%; text-align:left; padding:8px 10px; border-radius:8px; font-size:13px; }
  .qb-pick-row.on { background:var(--c-pri-soft); }
  .qb-linked { position:absolute; right:8px; top:50%; transform:translateY(-50%); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; padding:2px 7px; border-radius:999px; background:#dcfce7; color:#15803d; pointer-events:none; }
  .cin.font-semibold:has(~ .qb-linked) { padding-right:74px; }
</style>
@endpush

@push('scripts')
<script>
window.CRM = (() => {
  const ic = {
    call:'<path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.948.684l1.498 4.493a1 1 0 01-.502 1.21l-2.257 1.13a11.042 11.042 0 005.516 5.516l1.13-2.257a1 1 0 011.21-.502l4.493 1.498a1 1 0 01.684.949V19a2 2 0 01-2 2h-1C9.716 21 3 14.284 3 6V5z"/>',
    whatsapp:'<path stroke-linecap="round" stroke-linejoin="round" d="M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z"/>',
    meeting:'<path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a4 4 0 00-3-3.87M9 20H4v-2a4 4 0 013-3.87m6-1.13a4 4 0 10-4-4 4 4 0 004 4zm6-4a4 4 0 11-8 0 4 4 0 018 0z"/>',
    demo:'<path stroke-linecap="round" stroke-linejoin="round" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
    visit:'<path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a2 2 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>',
    email:'<path stroke-linecap="round" stroke-linejoin="round" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/>',
    note:'<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>',
    brochure:'<path stroke-linecap="round" stroke-linejoin="round" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/>',
    quotation:'<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
    stage:'<path stroke-linecap="round" stroke-linejoin="round" d="M13 7l5 5m0 0l-5 5m5-5H6"/>',
  };
  const STAGES = {
    new:               { label:'New',               color:'#64748b', bg:'#f1f5f9' },
    contacted:         { label:'Contacted',         color:'#0284c7', bg:'#e0f2fe' },
    brochure_sent:     { label:'Brochure Sent',     color:'#0891b2', bg:'#cffafe' },
    quotation_sent:    { label:'Quotation Sent',    color:'#4f46e5', bg:'#e0e7ff' },
    meeting_scheduled: { label:'Meeting',           color:'#7c3aed', bg:'#ede9fe' },
    demonstration:     { label:'Demonstration',     color:'#c026d3', bg:'#fae8ff' },
    negotiation:       { label:'Negotiation',       color:'#d97706', bg:'#fef3c7' },
    won:               { label:'Won',               color:'#059669', bg:'#d1fae5' },
    lost:              { label:'Lost',              color:'#dc2626', bg:'#fee2e2' },
  };
  const TYPES = {
    call:      { label:'Call',          color:'#2563eb', bg:'#dbeafe' },
    whatsapp:  { label:'WhatsApp',      color:'#16a34a', bg:'#dcfce7' },
    meeting:   { label:'Meeting',       color:'#7c3aed', bg:'#ede9fe' },
    demo:      { label:'Demonstration', color:'#c026d3', bg:'#fae8ff' },
    visit:     { label:'Site Visit',    color:'#0d9488', bg:'#ccfbf1' },
    email:     { label:'Email',         color:'#ea580c', bg:'#ffedd5' },
    note:      { label:'Note',          color:'#64748b', bg:'#f1f5f9' },
    brochure:  { label:'Brochure',      color:'#0891b2', bg:'#cffafe' },
    quotation: { label:'Quotation',     color:'#4f46e5', bg:'#e0e7ff' },
    stage:     { label:'Stage',         color:'#475569', bg:'#f1f5f9' },
  };
  const TEMPS = {
    hot:  { label:'Hot',  emoji:'🔥', color:'#dc2626', bg:'#fee2e2' },
    warm: { label:'Warm', emoji:'☀️', color:'#d97706', bg:'#fef3c7' },
    cold: { label:'Cold', emoji:'❄️', color:'#0284c7', bg:'#e0f2fe' },
  };
  const MACHINES = {
    vehicle: { label:'Vehicle Model', short:'Vehicle', icon:'<path stroke-linecap="round" stroke-linejoin="round" d="M8 17a2 2 0 11-4 0 2 2 0 014 0zM20 17a2 2 0 11-4 0 2 2 0 014 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M13 16V6a1 1 0 00-1-1H4a1 1 0 00-1 1v10a1 1 0 001 1h1m8-1a1 1 0 01-1 1H9m4-1V8a1 1 0 011-1h2.586a1 1 0 01.707.293l3.414 3.414a1 1 0 01.293.707V16a1 1 0 01-1 1h-1m-6-1a1 1 0 001 1h1"/>' },
    shop:    { label:'Shop Model',    short:'Shop',    icon:'<path stroke-linecap="round" stroke-linejoin="round" d="M3 9l1.5-5h15L21 9M3 9h18M3 9a3 3 0 006 0 3 3 0 006 0 3 3 0 006 0M5 12v8h14v-8M10 20v-5h4v5"/>' },
  };
  const OUTCOMES = {
    interested:'Interested', very_interested:'Very interested 🔥', not_interested:'Not interested', no_answer:'No answer',
    call_back:'Asked to call back', wants_quotation:'Wants a quotation', wants_demo:'Wants a demonstration',
    negotiating:'Negotiating price', completed:'Completed', rescheduled:'Rescheduled',
  };
  const pad = n => String(n).padStart(2, '0');
  const dayStart = d => { const x = new Date(d); x.setHours(0,0,0,0); return x; };

  let metaPromise = null;
  return {
    STAGES, TYPES, TEMPS, MACHINES, OUTCOMES,
    STAGE_KEYS: Object.keys(STAGES),
    OPEN_STAGES: Object.keys(STAGES).filter(s => s !== 'won' && s !== 'lost'),
    SCHEDULE_TYPES: ['call','whatsapp','meeting','demo','visit','email'],
    icon(type, cls = 'w-4 h-4') {
      return `<svg class="${cls}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">${ic[type] ?? ic.note}</svg>`;
    },
    machineIcon(m, cls = 'w-4 h-4') { return `<svg class="${cls}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">${MACHINES[m]?.icon ?? ''}</svg>`; },
    stage(s) { return STAGES[s] ?? { label:s ?? '—', color:'#64748b', bg:'#f1f5f9' }; },
    /**
     * A lead's status as shown on badges: what has really happened, read from the
     * follow-up steps — not the pipeline stage someone clicked. Won / Lost are
     * outcomes, so those come from the stage. Needs the step columns plus
     * meeting_done and contacted (the API adds them via withProgress()).
     */
    /** Progress statuses in order — same keys as CrmLead::PROGRESS on the server. */
    PROGRESS: [
      ['new', 'New'], ['contacted', 'Contacted'], ['brochure_sent', 'Brochure Sent'], ['quotation_sent', 'Quotation Sent'],
      ['meeting_scheduled', 'Meeting Scheduled'], ['meeting_completed', 'Meeting Completed'],
      ['demo_scheduled', 'Demo Scheduled'], ['demo_completed', 'Demo Completed'], ['won', 'Won'], ['lost', 'Lost'],
    ],
    progress(l) {
      const s = k => this.stage(k), v = (label, k) => ({ ...s(k), label });
      if (!l) return s('new');
      if (l.stage === 'won' || l.stage === 'lost') return s(l.stage);
      if (l.demo_done_at) return v('Demo Completed', 'demonstration');
      if (l.demo_at) return v('Demo Scheduled', 'demonstration');
      if (l.meeting_done) return v('Meeting Completed', 'meeting_scheduled');
      if (l.meeting_at) return v('Meeting Scheduled', 'meeting_scheduled');
      if (l.quotation_sent_at) return s('quotation_sent');
      if (l.brochure_sent_at) return s('brochure_sent');
      return s(l.contacted ? 'contacted' : 'new');
    },
    /** The PROGRESS key for a lead — the same reading as progress(), as a key. */
    progressKey(l) {
      if (!l) return 'new';
      if (l.stage === 'won' || l.stage === 'lost') return l.stage;
      if (l.demo_done_at) return 'demo_completed';
      if (l.demo_at) return 'demo_scheduled';
      if (l.meeting_done) return 'meeting_completed';
      if (l.meeting_at) return 'meeting_scheduled';
      if (l.quotation_sent_at) return 'quotation_sent';
      if (l.brochure_sent_at) return 'brochure_sent';
      return l.contacted ? 'contacted' : 'new';
    },
    type(t)  { return TYPES[t] ?? TYPES.note; },
    temp(t)  { return TEMPS[t] ?? TEMPS.warm; },
    badge(meta) { return `background:${meta.bg};color:${meta.color}`; },

    loadMeta(force = false) {
      if (!metaPromise || force) metaPromise = apiFetch('/crm/meta').then(r => r.json()).then(m => (this._meta = m));
      return metaPromise;
    },
    _meta: null,
    REP_PALETTE: ['#2563eb','#ea580c','#059669','#c026d3','#d97706','#0891b2','#7c3aed','#dc2626','#65a30d','#db2777','#0f766e','#4338ca'],
    /** Each sales person's own colour (set in CRM Settings → Sales Team Colours). */
    repColor(id, name) {
      const u = (this._meta?.users ?? []).find(x => String(x.id) === String(id));
      return u?.color ?? (id ? this.REP_PALETTE[Number(id) % this.REP_PALETTE.length] : '#94a3b8');
    },
    repName(id) { return (this._meta?.users ?? []).find(x => String(x.id) === String(id))?.name ?? ''; },

    // ── Formatting ──
    money(v) { return 'Rs. ' + Number(v ?? 0).toLocaleString('en-LK', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); },
    moneyShort(v) {
      const n = Number(v ?? 0);
      if (n >= 1e6) return 'Rs. ' + (n / 1e6).toFixed(n >= 1e7 ? 1 : 2).replace(/\.0+$/, '') + 'M';
      if (n >= 1e3) return 'Rs. ' + (n / 1e3).toFixed(0) + 'K';
      return 'Rs. ' + n.toFixed(0);
    },
    date(d) { return d ? new Date(String(d).length === 10 ? d + 'T00:00:00' : d).toLocaleDateString('en-GB', { day:'2-digit', month:'short', year:'numeric' }) : '—'; },
    dateShort(d) { return d ? new Date(d).toLocaleDateString('en-GB', { day:'numeric', month:'short' }) : '—'; },
    time(d) { return d ? new Date(d).toLocaleTimeString('en-US', { hour:'numeric', minute:'2-digit' }) : ''; },
    dateTime(d) { return d ? this.date(d) + ', ' + this.time(d) : '—'; },
    /** "Today", "Tomorrow", "3 days overdue", "in 4 days", or a date. */
    relDay(d) {
      if (!d) return '';
      const diff = Math.round((dayStart(d) - dayStart(new Date())) / 864e5);
      if (diff === 0) return 'Today';
      if (diff === 1) return 'Tomorrow';
      if (diff === -1) return 'Yesterday';
      if (diff < 0) return Math.abs(diff) + ' days ago';
      if (diff < 7) return 'in ' + diff + ' days';
      return this.dateShort(d);
    },
    dueState(d) {
      if (!d) return 'none';
      const diff = Math.round((dayStart(d) - dayStart(new Date())) / 864e5);
      return diff < 0 ? 'overdue' : diff === 0 ? 'today' : 'upcoming';
    },
    ago(d) {
      const s = Math.floor((Date.now() - new Date(d).getTime()) / 1000);
      if (s < 60) return 'just now';
      if (s < 3600) return Math.floor(s / 60) + 'm ago';
      if (s < 86400) return Math.floor(s / 3600) + 'h ago';
      if (s < 86400 * 30) return Math.floor(s / 86400) + 'd ago';
      return this.date(d);
    },
    /** Value for <input type="datetime-local"> from any date, in local time. */
    toLocalInput(d) {
      const x = d ? new Date(d) : new Date();
      return `${x.getFullYear()}-${pad(x.getMonth() + 1)}-${pad(x.getDate())}T${pad(x.getHours())}:${pad(x.getMinutes())}`;
    },
    /** Tomorrow (or N days out) at 10:00 local — the default "next follow-up". */
    suggestAt(days = 1, hour = 10) { const d = new Date(); d.setDate(d.getDate() + days); d.setHours(hour, 0, 0, 0); return this.toLocalInput(d); },
    isoDate(d) { const x = new Date(d); return `${x.getFullYear()}-${pad(x.getMonth() + 1)}-${pad(x.getDate())}`; },
    initials(n) { return n ? n.trim().split(/\s+/).slice(0, 2).map(w => w[0].toUpperCase()).join('') : '?'; },
    avatar(n) {
      const c = ['#4f46e5','#0891b2','#059669','#d97706','#db2777','#7c3aed','#0369a1','#65a30d','#ea580c','#0d9488'];
      let h = 0; for (const ch of (n ?? '')) h = (h * 31 + ch.charCodeAt(0)) >>> 0;
      return c[h % c.length];
    },

    // ── WhatsApp ──
    /** Sri Lankan local numbers (07x…) → international 947x… for wa.me. */
    waNumber(phone) {
      let d = String(phone ?? '').replace(/\D/g, '');
      if (!d) return '';
      if (d.startsWith('00')) d = d.slice(2);
      if (d.length === 10 && d.startsWith('0')) d = '94' + d.slice(1);
      else if (d.length === 9) d = '94' + d;
      return d;
    },
    waLink(phone, text = '') {
      const n = this.waNumber(phone);
      return 'https://wa.me/' + n + (text ? '?text=' + encodeURIComponent(text) : '');
    },
    fill(tpl, vars) { return String(tpl ?? '').replace(/\{(\w+)\}/g, (m, k) => vars[k] ?? m); },
    telLink(phone) { return 'tel:' + String(phone ?? '').replace(/[^\d+]/g, ''); },
    leadWa(lead) { return lead?.whatsapp_no || lead?.contact_no; },
  };
})();

/* ─────────────────────────────────────────────────────────────────────────
   Alpine mixins — spread into a page's x-data. Each page supplies the hooks
   it cares about: onLeadSaved(lead), onActivityChanged(), onLeadChanged(lead).
   ───────────────────────────────────────────────────────────────────────── */

function crmLeadFormMixin() {
  return {
    lf: { open: false, id: null, saving: false, error: '', data: {}, dups: [], withFollowup: true, fu: {} },
    leadBlank() {
      return {
        lead_date: CRM.isoDate(new Date()), customer_name: '', business_name: '', contact_no: '', whatsapp_no: '',
        sameWa: true, email: '', address: '', district: '', city: '', business_type: '', remarks: '',
        lead_source: '', source_detail: '', machine_type: '', interested_model: '', expected_value: '',
        temperature: 'warm', assigned_to: this.meta?.can?.view_all ? '' : (this.meta?.me?.id ?? ''),
      };
    },
    openLeadCreate(preset = {}) {
      this.lf = { open: true, id: null, saving: false, error: '', data: { ...this.leadBlank(), ...preset }, dups: [], withFollowup: true,
                  fu: { type: 'call', scheduled_at: CRM.suggestAt(1), notes: '' } };
    },
    openLeadEdit(lead) {
      const d = {};
      Object.keys(this.leadBlank()).forEach(k => d[k] = lead[k] ?? '');
      d.lead_date = (lead.lead_date ?? '').slice(0, 10);
      d.sameWa = !lead.whatsapp_no || lead.whatsapp_no === lead.contact_no;
      d.assigned_to = lead.assigned_to ?? '';
      this.lf = { open: true, id: lead.id, saving: false, error: '', data: d, dups: [], withFollowup: false, fu: {} };
    },
    leadCities() { return (this.meta?.districts ?? []).find(d => d.name === this.lf.data.district)?.cities ?? []; },
    async checkDup() {
      const d = this.lf.data;
      if (!d.contact_no && !d.whatsapp_no) { this.lf.dups = []; return; }
      try {
        const qs = new URLSearchParams({ phone: d.contact_no || '', whatsapp: d.sameWa ? '' : (d.whatsapp_no || ''), exclude: this.lf.id || '' });
        this.lf.dups = (await apiFetch('/crm/leads/check-duplicate?' + qs).then(r => r.json())).matches ?? [];
      } catch (e) { this.lf.dups = []; }
    },
    async saveLead() {
      const d = this.lf.data;
      if (!d.customer_name?.trim() || !d.contact_no?.trim()) { this.lf.error = 'Customer name and contact number are required.'; return; }
      this.lf.saving = true; this.lf.error = '';
      const payload = { ...d, whatsapp_no: d.sameWa ? d.contact_no : d.whatsapp_no, expected_value: d.expected_value || 0,
                        assigned_to: d.assigned_to || null, machine_type: d.machine_type || null };
      delete payload.sameWa;
      if (!this.lf.id && this.lf.withFollowup && this.lf.fu.scheduled_at) payload.first_followup = this.lf.fu;
      try {
        const r = await apiFetch(this.lf.id ? '/crm/leads/' + this.lf.id : '/crm/leads', { method: this.lf.id ? 'PUT' : 'POST', body: JSON.stringify(payload) });
        const lead = await r.json();
        toast(this.lf.id ? 'Lead updated' : `Lead ${lead.lead_code} created`);
        const wasNew = !this.lf.id;
        this.lf.open = false;
        this.onLeadSaved?.(lead, wasNew);
      } catch (e) { this.lf.error = e.message; }
      finally { this.lf.saving = false; }
    },
  };
}

function crmActivityMixin() {
  return {
    sf: { open: false, lead: null, id: null, saving: false, error: '', data: {} },          // schedule / edit / log
    cf: { open: false, act: null, saving: false, error: '', data: {}, chain: true, next: {} }, // complete
    openSchedule(lead, type = 'call', opts = {}) {
      this.sf = { open: true, lead, id: null, saving: false, error: '', mode: opts.mode ?? 'schedule',
                  data: { type, scheduled_at: opts.at ?? CRM.suggestAt(1), notes: '', assigned_to: lead.assigned_to ?? '', outcome: '' } };
    },
    openEditActivity(act, lead) {
      this.sf = { open: true, lead: lead ?? act.lead, id: act.id, saving: false, error: '', mode: 'edit',
                  data: { type: act.type, scheduled_at: CRM.toLocalInput(act.scheduled_at), notes: act.notes ?? '', assigned_to: act.assigned_to ?? '' } };
    },
    async saveSchedule() {
      const s = this.sf; s.saving = true; s.error = '';
      try {
        const body = { ...s.data, assigned_to: s.data.assigned_to || null };
        if (s.mode === 'note') { body.type = 'note'; delete body.scheduled_at; }
        if (s.mode === 'log') { body.log_completed = true; }
        if (s.mode !== 'log') delete body.outcome;
        if (s.id) await apiFetch('/crm/activities/' + s.id, { method: 'PUT', body: JSON.stringify(body) });
        else await apiFetch('/crm/leads/' + s.lead.id + '/activities', { method: 'POST', body: JSON.stringify(body) });
        toast(s.mode === 'note' ? 'Note added' : s.mode === 'log' ? 'Interaction logged' : s.id ? 'Follow-up updated' : 'Follow-up scheduled');
        s.open = false;
        this.onActivityChanged?.();
      } catch (e) { s.error = e.message; }
      finally { s.saving = false; }
    },
    openComplete(act) {
      this.cf = { open: true, act, saving: false, error: '', chain: true,
                  data: { outcome: '', result_notes: '', temperature: '' },
                  next: { type: act.type === 'demo' || act.type === 'meeting' ? 'call' : act.type, scheduled_at: CRM.suggestAt(2), notes: '' } };
    },
    async saveComplete() {
      const c = this.cf; c.saving = true; c.error = '';
      try {
        const body = { ...c.data, temperature: c.data.temperature || null };
        if (c.chain) body.next = c.next;
        await apiFetch('/crm/activities/' + c.act.id + '/complete', { method: 'POST', body: JSON.stringify(body) });
        toast(c.chain ? 'Done — next follow-up scheduled' : 'Follow-up completed');
        c.open = false;
        this.onActivityChanged?.();
      } catch (e) { c.error = e.message; }
      finally { c.saving = false; }
    },
    async reopenActivity(act) {
      await apiFetch('/crm/activities/' + act.id + '/reopen', { method: 'POST' });
      toast('Follow-up reopened'); this.onActivityChanged?.();
    },
    async deleteActivity(act) {
      if (!confirm('Remove this follow-up?')) return;
      await apiFetch('/crm/activities/' + act.id, { method: 'DELETE' });
      toast('Follow-up removed'); this.onActivityChanged?.();
    },
    /** Opens WhatsApp with the follow-up message — the browser handles the actual send. */
    waFollowup(lead) {
      const msg = CRM.fill(this.meta?.whatsapp?.crm_wa_followup ?? '', this.waVars(lead));
      window.open(CRM.waLink(CRM.leadWa(lead), msg), '_blank');
    },
    waVars(lead, extra = {}) {
      return { name: lead.customer_name, company: this.meta?.company?.name ?? '', sales_person: lead.assignee?.name ?? this.meta?.me?.name ?? '', ...extra };
    },
  };
}
/** Quotation items picked from the products list: fills the name, sale price and
    machine specifications. Pages may define onProductPicked(it). */
function crmProductPickerMixin() {
  return {
    products: [],
    loadProducts() {
      apiFetch('/crm/products').then(r => r.json()).then(p => this.products = p).catch(() => {});   // typing an item still works without it
    },
    /** Products whose name / SKU / code contain every word typed; all of them while the box is empty. */
    productMatches(it) {
      if (it.product_id) return [];
      const words = String(it.description ?? '').toLowerCase().split(/\s+/).filter(Boolean);
      return this.products.filter(p => {
        const hay = [p.name, p.sku, p.code].filter(Boolean).join(' ').toLowerCase();
        return words.every(w => hay.includes(w));
      }).slice(0, 30);
    },
    /** Fill the item from the product; specifications become "Label : value" lines. */
    pickProduct(it, p) {
      const specs = (p.specifications ?? []).map(s => s.label + ' : ' + String(s.value).replace(/\s*\n\s*/g, ', ')).join('\n');
      const keepTyped = it.specs?.trim() && specs && it.specs.trim() !== specs
        && !confirm('This item already has specifications. Replace them with the product\'s?');
      Object.assign(it, { description: p.name, unit_price: Number(p.selling_price) || 0, product_id: p.id, _open: false });
      if (!keepTyped && specs) it.specs = specs;
      this.onProductPicked?.(it);
    },
  };
}
</script>
@endpush
