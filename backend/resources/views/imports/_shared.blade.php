{{-- Machine Imports design system + JS helpers. Include once per Imports page. --}}
@push('head')
<style>
  /* ── Tokens ── */
  .imp { --i-ink:#0b1220; --i-ink2:#475569; --i-ink3:#94a3b8; --i-line:#e6eaf2; --i-soft:#f5f7fb; --i-card:#fff;
         --i-pri:#4f46e5; --i-pri-soft:#eef2ff; --i-acc:#059669; --i-acc2:#10b981; --i-acc-soft:#ecfdf5;
         --i-gold:#b45309; --i-gold-soft:#fffbeb; --i-bad:#dc2626;
         --i-r-lg:18px; --i-sh1:0 1px 2px rgba(15,23,42,.04),0 6px 20px rgba(15,23,42,.05); --i-sh2:0 24px 60px rgba(15,23,42,.18);
         color:var(--i-ink); }
  .dark .imp { --i-ink:#f1f5f9; --i-ink2:#cbd5e1; --i-ink3:#64748b; --i-line:#28324a; --i-soft:#131a2a; --i-card:#1a2234;
               --i-pri-soft:rgba(99,102,241,.14); --i-acc-soft:rgba(16,185,129,.12); --i-gold-soft:rgba(180,83,9,.16); --i-sh1:0 1px 2px rgba(0,0,0,.3); }
  .imp .num { font-variant-numeric:tabular-nums; }

  /* ── Sub navigation ── */
  .imp-nav { display:flex; align-items:center; gap:10px; flex-wrap:wrap; margin-bottom:18px; }
  .imp-tabs { display:flex; gap:2px; padding:4px; border-radius:14px; background:var(--i-card); border:1px solid var(--i-line); box-shadow:var(--i-sh1); }
  .imp-tab { display:flex; align-items:center; gap:7px; padding:8px 14px; border-radius:10px; font-size:13px; font-weight:600; color:var(--i-ink2); text-decoration:none; white-space:nowrap; transition:all .18s; }
  .imp-tab svg { width:15px; height:15px; opacity:.75; }
  .imp-tab:hover { background:var(--i-soft); color:var(--i-ink); }
  .imp-tab.on { background:linear-gradient(135deg,#047857,#10b981); color:#fff; box-shadow:0 4px 14px rgba(5,150,105,.35); }
  .imp-tab.on svg { opacity:1; }

  /* ── Surfaces ── */
  .icard { background:var(--i-card); border:1px solid var(--i-line); border-radius:var(--i-r-lg); box-shadow:var(--i-sh1); }
  .icard-hd { display:flex; align-items:center; justify-content:space-between; gap:12px; padding:16px 20px; border-bottom:1px solid var(--i-line); flex-wrap:wrap; }
  .icard-title { font-size:14.5px; font-weight:750; letter-spacing:-.01em; display:flex; align-items:center; gap:9px; }
  .icard-sub { font-size:12px; color:var(--i-ink3); margin-top:2px; font-weight:500; }
  .icard-bd { padding:20px; }
  .ihero { position:relative; overflow:hidden; border-radius:22px; padding:24px 26px; color:#fff;
           background:radial-gradient(900px 320px at 0% 0%,rgba(16,185,129,.38),transparent 60%),radial-gradient(800px 300px at 100% 100%,rgba(99,102,241,.42),transparent 60%),linear-gradient(135deg,#06101f,#0b1d33 50%,#0d1530);
           box-shadow:0 22px 55px rgba(6,16,31,.38); }
  .ihero::after { content:''; position:absolute; inset:0; background-image:radial-gradient(rgba(255,255,255,.08) 1px,transparent 1px); background-size:18px 18px; mask-image:linear-gradient(90deg,transparent,#000 75%); -webkit-mask-image:linear-gradient(90deg,transparent,#000 75%); pointer-events:none; }
  .ihero > * { position:relative; z-index:1; }
  .ihero .eyebrow { font-size:11px; font-weight:800; letter-spacing:.16em; text-transform:uppercase; color:#6ee7b7; }
  .ihero .glass { background:rgba(255,255,255,.07); border:1px solid rgba(255,255,255,.12); border-radius:14px; padding:12px 14px; backdrop-filter:blur(6px); }
  .ihero .glass .l { font-size:10.5px; font-weight:700; letter-spacing:.08em; text-transform:uppercase; color:rgba(255,255,255,.55); }
  .ihero .glass .v { font-size:19px; font-weight:800; letter-spacing:-.02em; margin-top:3px; font-variant-numeric:tabular-nums; }
  .ihero .glass .s { font-size:11.5px; color:rgba(255,255,255,.6); margin-top:2px; font-variant-numeric:tabular-nums; }
  .iroute { display:flex; align-items:center; gap:10px; font-size:12px; font-weight:650; color:rgba(255,255,255,.8); }
  .iroute .pt { display:flex; align-items:center; gap:6px; white-space:nowrap; }
  .iroute .pt i { width:8px; height:8px; border-radius:50%; background:#34d399; box-shadow:0 0 0 4px rgba(52,211,153,.18); }
  .iroute .ln { flex:1; min-width:26px; height:2px; background-image:linear-gradient(90deg,rgba(255,255,255,.45) 50%,transparent 50%); background-size:8px 2px; }

  /* ── KPI tiles ── */
  .ikpis { display:grid; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); gap:12px; }
  .ikpi { background:var(--i-card); border:1px solid var(--i-line); border-radius:16px; padding:15px 16px; box-shadow:var(--i-sh1); transition:transform .18s, box-shadow .18s; text-align:left; }
  .ikpi:hover { transform:translateY(-2px); box-shadow:0 12px 28px rgba(15,23,42,.08); }
  .ikpi .ic { width:36px; height:36px; border-radius:11px; display:flex; align-items:center; justify-content:center; margin-bottom:10px; }
  .ikpi .ic svg { width:18px; height:18px; }
  .ikpi .v { font-size:22px; font-weight:800; letter-spacing:-.03em; line-height:1.1; font-variant-numeric:tabular-nums; }
  .ikpi .l { font-size:10.5px; font-weight:700; color:var(--i-ink3); text-transform:uppercase; letter-spacing:.07em; margin-top:4px; }
  .ikpi .h { font-size:11.5px; color:var(--i-ink2); margin-top:5px; }
  .ikpi.on { border-color:#34d399; box-shadow:0 0 0 3px rgba(16,185,129,.14); }

  /* ── Buttons & inputs ── */
  .ibtn { display:inline-flex; align-items:center; justify-content:center; gap:7px; height:36px; padding:0 14px; border-radius:10px; font-size:13px; font-weight:650; border:1px solid var(--i-line); background:var(--i-card); color:var(--i-ink); cursor:pointer; transition:all .15s; white-space:nowrap; text-decoration:none; }
  .ibtn:hover { border-color:#a7f3d0; background:var(--i-soft); }
  .ibtn svg { width:15px; height:15px; flex-shrink:0; }
  .ibtn:disabled { opacity:.55; cursor:not-allowed; }
  .ibtn.pri { background:linear-gradient(135deg,#047857,#10b981); color:#fff; border-color:transparent; box-shadow:0 4px 14px rgba(5,150,105,.32); }
  .ibtn.pri:hover { filter:brightness(1.06); transform:translateY(-1px); }
  .ibtn.dark { background:#0b1220; color:#fff; border-color:transparent; }
  .ibtn.light { background:rgba(255,255,255,.1); color:#fff; border-color:rgba(255,255,255,.18); }
  .ibtn.light:hover { background:rgba(255,255,255,.18); }
  .ibtn.danger { color:#dc2626; }
  .ibtn.danger:hover { background:#fef2f2; border-color:#fecaca; }
  .ibtn.ghost { border-color:transparent; background:transparent; }
  .ibtn.sm { height:30px; padding:0 10px; font-size:12px; border-radius:8px; }
  .ibtn.icon { width:34px; padding:0; }
  .ibtn.sm.icon { width:30px; }
  .iin { width:100%; height:38px; padding:0 12px; border:1px solid var(--i-line); border-radius:10px; background:var(--i-card); color:var(--i-ink); font-size:13.5px; outline:none; transition:border-color .15s, box-shadow .15s; }
  textarea.iin { height:auto; padding:9px 12px; line-height:1.5; resize:vertical; }
  .iin:focus { border-color:#34d399; box-shadow:0 0 0 4px rgba(16,185,129,.14); }
  .iin:disabled, .iin[readonly] { background:var(--i-soft); color:var(--i-ink2); }
  select.iin { appearance:none; -webkit-appearance:none; padding-right:30px; background-image:url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 20 20' fill='%2394a3b8'%3E%3Cpath fill-rule='evenodd' d='M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z' clip-rule='evenodd'/%3E%3C/svg%3E"); background-repeat:no-repeat; background-position:right 9px center; background-size:15px; }
  .iaddon { position:relative; }
  .iaddon .iin { padding-left:38px; }
  .iaddon > span { position:absolute; left:1px; top:1px; bottom:1px; width:32px; display:flex; align-items:center; justify-content:center; font-size:12px; font-weight:800; color:var(--i-ink3); border-right:1px solid var(--i-line); border-radius:10px 0 0 10px; background:var(--i-soft); }
  .iaddon.r .iin { padding-left:12px; padding-right:44px; }
  .iaddon.r > span { left:auto; right:1px; width:40px; border-right:none; border-left:1px solid var(--i-line); border-radius:0 10px 10px 0; }
  .ilbl { display:block; font-size:11px; font-weight:700; color:var(--i-ink2); margin-bottom:6px; letter-spacing:.02em; }
  .ilbl .req { color:#ef4444; }
  .ihint { font-size:11.5px; color:var(--i-ink3); margin-top:5px; }
  .iconv { font-size:11.5px; font-weight:700; color:var(--i-acc); margin-top:5px; font-variant-numeric:tabular-nums; }
  .isearch { position:relative; }
  .isearch svg { position:absolute; left:11px; top:50%; transform:translateY(-50%); width:15px; height:15px; color:var(--i-ink3); pointer-events:none; }
  .isearch .iin { padding-left:34px; }
  .igrid { display:grid; gap:14px; grid-template-columns:repeat(auto-fit,minmax(200px,1fr)); }

  /* Choice cards (route, port, method…) */
  .ichoice { display:grid; gap:10px; grid-template-columns:repeat(auto-fit,minmax(180px,1fr)); }
  .ichoice button { text-align:left; border:1.5px solid var(--i-line); background:var(--i-card); border-radius:14px; padding:12px 14px; cursor:pointer; transition:all .15s; display:flex; gap:11px; align-items:flex-start; }
  .ichoice button:hover { border-color:#a7f3d0; }
  .ichoice button .ic { width:34px; height:34px; border-radius:10px; background:var(--i-soft); color:var(--i-ink2); display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .ichoice button .ic svg { width:17px; height:17px; }
  .ichoice button b { display:block; font-size:13px; font-weight:750; }
  .ichoice button small { display:block; font-size:11.5px; color:var(--i-ink3); margin-top:1px; }
  .ichoice button.on { border-color:#10b981; background:var(--i-acc-soft); box-shadow:0 0 0 3px rgba(16,185,129,.12); }
  .ichoice button.on .ic { background:linear-gradient(135deg,#047857,#10b981); color:#fff; }
  .iseg { display:inline-flex; padding:3px; gap:2px; background:var(--i-soft); border:1px solid var(--i-line); border-radius:11px; }
  .iseg button { border:none; background:transparent; padding:6px 12px; border-radius:8px; font-size:12px; font-weight:700; color:var(--i-ink2); cursor:pointer; }
  .iseg button.on { background:var(--i-card); color:var(--i-ink); box-shadow:0 1px 4px rgba(15,23,42,.12); }

  /* ── Badges ── */
  .ibadge { display:inline-flex; align-items:center; gap:5px; padding:3px 9px; border-radius:99px; font-size:11px; font-weight:750; white-space:nowrap; line-height:1.4; }
  .ibadge .dot { width:6px; height:6px; border-radius:50%; background:currentColor; }
  .itag { font-size:10.5px; font-weight:700; color:var(--i-ink2); background:var(--i-soft); border:1px solid var(--i-line); padding:1px 7px; border-radius:6px; font-family:ui-monospace,SFMono-Regular,Menlo,monospace; }
  .imuted { color:var(--i-ink3); }

  /* ── Table ── */
  .itable { width:100%; border-collapse:separate; border-spacing:0; }
  .itable th { text-align:left; padding:11px 14px; font-size:10.5px; font-weight:750; text-transform:uppercase; letter-spacing:.07em; color:var(--i-ink3); background:var(--i-soft); border-bottom:1px solid var(--i-line); white-space:nowrap; }
  .itable td { padding:12px 14px; border-bottom:1px solid var(--i-line); font-size:13px; vertical-align:middle; }
  .itable tbody tr:last-child td { border-bottom:none; }
  .itable tbody tr:hover { background:rgba(16,185,129,.035); }
  .isum th, .isum td { white-space:nowrap; }
  .isum td:first-child { white-space:normal; min-width:230px; }
  .itable tfoot td { padding:12px 14px; font-weight:800; background:var(--i-soft); border-top:1px solid var(--i-line); }

  /* ── Shipment tracker (horizontal, milestone nodes) ── */
  .itrk-wrap { overflow-x:auto; padding:6px 2px 4px; }
  .itrk { display:grid; grid-template-columns:repeat(8,minmax(96px,1fr)); min-width:780px; }
  .itrk-step { position:relative; display:flex; flex-direction:column; align-items:center; text-align:center; padding:0 4px; }
  .itrk-step::before { content:''; position:absolute; top:24px; right:50%; width:100%; height:4px; background:var(--i-line); border-radius:4px; z-index:0; }
  .itrk-step:first-child::before { display:none; }
  .itrk-step.done::before, .itrk-step.current::before { background:linear-gradient(90deg,#10b981,#059669); }
  .itrk-node { position:relative; z-index:1; width:52px; height:52px; border-radius:50%; display:flex; align-items:center; justify-content:center; background:var(--i-card); border:2px solid var(--i-line); color:var(--i-ink3); transition:all .2s; }
  .itrk-node svg { width:22px; height:22px; }
  .itrk-step.done .itrk-node { background:linear-gradient(135deg,#047857,#10b981); border-color:transparent; color:#fff; box-shadow:0 6px 16px rgba(5,150,105,.32); }
  .itrk-step.current .itrk-node { background:linear-gradient(135deg,#047857,#10b981); border-color:transparent; color:#fff; box-shadow:0 0 0 6px rgba(16,185,129,.18),0 8px 20px rgba(5,150,105,.35); animation:itrk-pulse 2.2s ease-in-out infinite; }
  @keyframes itrk-pulse { 0%,100% { box-shadow:0 0 0 6px rgba(16,185,129,.18),0 8px 20px rgba(5,150,105,.35); } 50% { box-shadow:0 0 0 11px rgba(16,185,129,.06),0 8px 20px rgba(5,150,105,.35); } }
  .itrk-lbl { margin-top:10px; font-size:10.5px; font-weight:800; letter-spacing:.06em; text-transform:uppercase; color:var(--i-ink3); }
  .itrk-step.done .itrk-lbl, .itrk-step.current .itrk-lbl { color:var(--i-ink); }
  .itrk-date { font-size:11.5px; font-weight:600; color:var(--i-acc); margin-top:3px; font-variant-numeric:tabular-nums; min-height:16px; }
  .itrk-cancel .itrk-step.done .itrk-node, .itrk-cancel .itrk-step.current .itrk-node { background:#94a3b8; box-shadow:none; animation:none; }
  .itrk-cancel .itrk-step.done::before, .itrk-cancel .itrk-step.current::before { background:#cbd5e1; }

  /* Mini tracker in lists */
  .imini { display:flex; align-items:center; gap:0; }
  .imini i { width:9px; height:9px; border-radius:50%; background:var(--i-line); flex-shrink:0; position:relative; z-index:1; }
  .imini b { flex:1; height:2px; background:var(--i-line); min-width:8px; }
  .imini i.on { background:#10b981; }
  .imini b.on { background:#10b981; }
  .imini i.cur { background:#10b981; box-shadow:0 0 0 4px rgba(16,185,129,.2); }

  /* Progress */
  .ibar { height:7px; border-radius:99px; background:var(--i-soft); overflow:hidden; border:1px solid var(--i-line); }
  .ibar > div { height:100%; border-radius:99px; background:linear-gradient(90deg,#10b981,#059669); transition:width .4s; }

  /* ── Step rail ── */
  .irail { position:sticky; top:0; display:flex; flex-direction:column; gap:2px; padding:8px; }
  .irail-item { display:flex; align-items:center; gap:11px; padding:9px 10px; border-radius:12px; border:none; background:transparent; cursor:pointer; text-align:left; width:100%; transition:background .15s; }
  .irail-item:hover { background:var(--i-soft); }
  .irail-item.on { background:var(--i-acc-soft); }
  .irail-item .n { width:26px; height:26px; border-radius:9px; display:flex; align-items:center; justify-content:center; font-size:11.5px; font-weight:800; background:var(--i-soft); color:var(--i-ink3); border:1px solid var(--i-line); flex-shrink:0; }
  .irail-item .n svg { width:14px; height:14px; }
  .irail-item.st-done .n { background:linear-gradient(135deg,#047857,#10b981); color:#fff; border-color:transparent; }
  .irail-item.st-part .n { background:#fffbeb; color:#b45309; border-color:#fde68a; }
  .irail-item.on .n { box-shadow:0 0 0 3px rgba(16,185,129,.2); }
  .irail-item .t { font-size:13px; font-weight:650; color:var(--i-ink); line-height:1.2; }
  .irail-item .s { font-size:11px; color:var(--i-ink3); margin-top:1px; }
  .irail-item.final .n { background:linear-gradient(135deg,#b45309,#f59e0b); color:#fff; border-color:transparent; }

  /* ── Section heads inside panels ── */
  .isec { font-size:11px; font-weight:800; text-transform:uppercase; letter-spacing:.1em; color:var(--i-acc); margin:24px 0 12px; display:flex; align-items:center; gap:10px; }
  .isec::after { content:''; flex:1; height:1px; background:var(--i-line); }
  .isec:first-child { margin-top:0; }
  .ipanel-hd { display:flex; align-items:flex-start; justify-content:space-between; gap:12px; margin-bottom:18px; flex-wrap:wrap; }
  .ipanel-hd .k { font-size:11px; font-weight:800; letter-spacing:.14em; text-transform:uppercase; color:var(--i-acc); }
  .ipanel-hd h2 { font-size:20px; font-weight:800; letter-spacing:-.02em; margin-top:2px; }
  .ipanel-hd p { font-size:12.5px; color:var(--i-ink3); margin-top:3px; max-width:560px; }
  .ipanel-ft { display:flex; justify-content:flex-end; gap:10px; margin-top:22px; padding-top:16px; border-top:1px solid var(--i-line); }

  /* Machine blocks */
  .imach { border:1px solid var(--i-line); border-radius:16px; background:var(--i-card); overflow:hidden; }
  .imach + .imach { margin-top:12px; }
  .imach-hd { display:flex; align-items:center; gap:12px; padding:12px 14px; background:var(--i-soft); border-bottom:1px solid var(--i-line); }
  .imach-ix { width:28px; height:28px; border-radius:9px; background:#0b1220; color:#fff; font-size:12px; font-weight:800; display:flex; align-items:center; justify-content:center; flex-shrink:0; }
  .dark .imach-ix { background:#334155; }
  .imach-bd { padding:14px; }

  /* Money summary strip */
  .imoney { display:grid; grid-template-columns:repeat(auto-fit,minmax(150px,1fr)); border:1px solid var(--i-line); border-radius:14px; overflow:hidden; background:var(--i-card); }
  .imoney > div { padding:12px 14px; border-right:1px solid var(--i-line); }
  .imoney > div:last-child { border-right:none; }
  .imoney .l { font-size:10.5px; font-weight:750; letter-spacing:.07em; text-transform:uppercase; color:var(--i-ink3); }
  .imoney .v { font-size:17px; font-weight:800; letter-spacing:-.02em; margin-top:3px; font-variant-numeric:tabular-nums; }
  .imoney .s { font-size:11.5px; color:var(--i-ink2); margin-top:1px; font-variant-numeric:tabular-nums; }

  /* ── Files ── */
  .idrop { border:1.5px dashed #cbd5e1; border-radius:14px; padding:16px; text-align:center; cursor:pointer; transition:all .15s; background:var(--i-soft); display:block; }
  .idrop:hover, .idrop.over { border-color:#10b981; background:var(--i-acc-soft); }
  .idrop .t { font-size:12.5px; font-weight:700; color:var(--i-ink2); }
  .idrop .s { font-size:11.5px; color:var(--i-ink3); margin-top:2px; }
  .ifiles { display:flex; flex-wrap:wrap; gap:8px; }
  .ifile { display:flex; align-items:center; gap:9px; border:1px solid var(--i-line); border-radius:12px; padding:6px 8px 6px 6px; background:var(--i-card); max-width:280px; text-decoration:none; color:var(--i-ink); transition:border-color .15s; }
  .ifile:hover { border-color:#a7f3d0; }
  .ifile .th { width:38px; height:38px; border-radius:9px; background:var(--i-soft); display:flex; align-items:center; justify-content:center; overflow:hidden; flex-shrink:0; font-size:9.5px; font-weight:900; color:#dc2626; letter-spacing:.04em; }
  .ifile .th img { width:100%; height:100%; object-fit:cover; }
  .ifile .nm { font-size:12px; font-weight:650; white-space:nowrap; overflow:hidden; text-overflow:ellipsis; max-width:170px; }
  .ifile .sz { font-size:10.5px; color:var(--i-ink3); }
  .ifile .x { margin-left:2px; width:22px; height:22px; border-radius:6px; display:flex; align-items:center; justify-content:center; color:var(--i-ink3); border:none; background:transparent; cursor:pointer; }
  .ifile .x:hover { background:#fef2f2; color:#dc2626; }
  .igallery { display:grid; grid-template-columns:repeat(auto-fill,minmax(110px,1fr)); gap:10px; }
  .igallery a { position:relative; display:block; aspect-ratio:1; border-radius:12px; overflow:hidden; border:1px solid var(--i-line); background:var(--i-soft); }
  .igallery img { width:100%; height:100%; object-fit:cover; transition:transform .3s; }
  .igallery a:hover img { transform:scale(1.05); }
  .igallery button { position:absolute; top:6px; right:6px; width:24px; height:24px; border-radius:7px; background:rgba(15,23,42,.65); color:#fff; border:none; cursor:pointer; display:flex; align-items:center; justify-content:center; }

  /* ── Modal ── */
  .ibackdrop { position:fixed; inset:0; z-index:60; background:rgba(6,16,31,.5); backdrop-filter:blur(4px); }
  .imodal-wrap { position:fixed; inset:0; z-index:61; display:flex; align-items:center; justify-content:center; padding:16px; }
  .imodal { width:100%; max-width:560px; max-height:92vh; display:flex; flex-direction:column; background:var(--i-card); border-radius:22px; box-shadow:var(--i-sh2); overflow:hidden; }
  .imodal.lg { max-width:760px; }
  .imodal-hd { padding:20px 24px 12px; display:flex; align-items:flex-start; justify-content:space-between; gap:10px; }
  .imodal-hd h3 { font-size:17px; font-weight:800; letter-spacing:-.02em; }
  .imodal-hd p { font-size:12.5px; color:var(--i-ink3); margin-top:2px; }
  .imodal-bd { padding:8px 24px 20px; overflow-y:auto; }
  .imodal-ft { padding:14px 24px; border-top:1px solid var(--i-line); display:flex; justify-content:flex-end; gap:10px; background:var(--i-soft); }
  .ix { width:34px; height:34px; border-radius:10px; display:flex; align-items:center; justify-content:center; color:var(--i-ink3); cursor:pointer; border:none; background:transparent; flex-shrink:0; }
  .ix:hover { background:var(--i-soft); color:var(--i-ink); }
  .ierr { font-size:12.5px; color:#b91c1c; background:#fef2f2; border:1px solid #fecaca; border-radius:10px; padding:9px 12px; }
  .inote { font-size:12.5px; color:#065f46; background:#ecfdf5; border:1px solid #a7f3d0; border-radius:10px; padding:10px 12px; }
  .dark .inote { background:rgba(6,95,70,.2); border-color:#065f46; color:#6ee7b7; }
  .iwarn { font-size:12.5px; color:#92400e; background:#fffbeb; border:1px solid #fde68a; border-radius:10px; padding:10px 12px; }

  .iempty { text-align:center; padding:56px 20px; color:var(--i-ink3); }
  .iempty .art { width:64px; height:64px; border-radius:20px; margin:0 auto 14px; display:flex; align-items:center; justify-content:center; background:linear-gradient(135deg,#ecfdf5,#eef2ff); color:#059669; }
  .iempty h4 { font-size:15px; font-weight:750; color:var(--i-ink); margin-bottom:4px; }

  .ifade-enter { transition:opacity .2s ease, transform .2s ease; }
  .ifade-start { opacity:0; transform:translateY(6px); }
  .ifade-end { opacity:1; transform:none; }
  .ispin { width:16px; height:16px; border-radius:50%; border:2px solid rgba(255,255,255,.4); border-top-color:#fff; animation:ispin .7s linear infinite; }
  .ispin.dk { border-color:#cbd5e1; border-top-color:#059669; }
  @keyframes ispin { to { transform:rotate(360deg); } }
  .iskel { background:linear-gradient(90deg,var(--i-soft) 25%,var(--i-line) 37%,var(--i-soft) 63%); background-size:400% 100%; animation:iskel 1.3s ease infinite; border-radius:10px; }
  @keyframes iskel { 0% { background-position:100% 50%; } 100% { background-position:0 50%; } }

  @media print {
    .imp .no-print, .imp-nav { display:none !important; }
    .imp .icard { box-shadow:none !important; break-inside:avoid; }
    .ihero { box-shadow:none !important; -webkit-print-color-adjust:exact; print-color-adjust:exact; }
    .imp * { -webkit-print-color-adjust:exact; print-color-adjust:exact; }
  }
</style>
@endpush

@push('scripts')
<script>
window.IMP = (() => {
  const I = {
    doc: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>',
    cash: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z"/>',
    box: '<path stroke-linecap="round" stroke-linejoin="round" d="M20 7l-8-4-8 4m16 0l-8 4m8-4v10l-8 4m0-10L4 7m8 4v10M4 7v10l8 4"/>',
    truck: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6.5h11v9.5H3zM14 9.5h3.6l3.4 3.6V16h-7"/><circle cx="7" cy="17.5" r="1.9"/><circle cx="17" cy="17.5" r="1.9"/>',
    anchor: '<circle cx="12" cy="5" r="2.2"/><path stroke-linecap="round" stroke-linejoin="round" d="M12 7.2V21m0 0c-4.4 0-8-3.1-8-7.5M12 21c4.4 0 8-3.1 8-7.5M2.5 13.5H5.5M18.5 13.5h3M8 11h8"/>',
    ship: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 14h18l-2.2 5.2a1.5 1.5 0 01-1.4.8H6.6a1.5 1.5 0 01-1.4-.8L3 14zM6 14V9h12v5M12 9V4m-2 0h4"/>',
    shield: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/>',
    pin: '<path stroke-linecap="round" stroke-linejoin="round" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z"/><path stroke-linecap="round" stroke-linejoin="round" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z"/>',
    building: '<path stroke-linecap="round" stroke-linejoin="round" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/>',
    cog: '<path stroke-linecap="round" stroke-linejoin="round" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z"/><circle cx="12" cy="12" r="3"/>',
    clipboard: '<path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>',
    lift: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 20V5m0 0h3m-3 15h16M8 16h9a2 2 0 002-2v-3h-6l-2-3H8v8z"/><circle cx="9" cy="19" r="1.4"/><circle cx="17" cy="19" r="1.4"/>',
    star: '<path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.5a.56.56 0 011.04 0l2.12 5.11a.56.56 0 00.48.35l5.52.44c.5.04.7.66.32.99l-4.2 3.6a.56.56 0 00-.18.56l1.28 5.38a.56.56 0 01-.84.61l-4.73-2.89a.56.56 0 00-.58 0l-4.73 2.89a.56.56 0 01-.84-.61l1.28-5.38a.56.56 0 00-.18-.56l-4.2-3.6a.56.56 0 01.32-.99l5.52-.44a.56.56 0 00.48-.35l2.12-5.11z"/>',
    check: '<path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/>',
    plus: '<path stroke-linecap="round" d="M12 5v14M5 12h14"/>',
    trash: '<path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/>',
    edit: '<path stroke-linecap="round" stroke-linejoin="round" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/>',
    upload: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M16 8l-4-4-4 4M12 4v12"/>',
    link: '<path stroke-linecap="round" stroke-linejoin="round" d="M10 6H6a2 2 0 00-2 2v10a2 2 0 002 2h10a2 2 0 002-2v-4M14 4h6m0 0v6m0-6L10 14"/>',
    refresh: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/>',
    print: '<path stroke-linecap="round" stroke-linejoin="round" d="M17 17h2a2 2 0 002-2v-4a2 2 0 00-2-2H5a2 2 0 00-2 2v4a2 2 0 002 2h2m2 4h6a2 2 0 002-2v-4a2 2 0 00-2-2H9a2 2 0 00-2 2v4a2 2 0 002 2zm8-12V5a2 2 0 00-2-2H9a2 2 0 00-2 2v4h10z"/>',
    copy: '<path stroke-linecap="round" stroke-linejoin="round" d="M8 16H6a2 2 0 01-2-2V6a2 2 0 012-2h8a2 2 0 012 2v2m-6 12h8a2 2 0 002-2v-8a2 2 0 00-2-2h-8a2 2 0 00-2 2v8a2 2 0 002 2z"/>',
    x: '<path stroke-linecap="round" d="M6 18L18 6M6 6l12 12"/>',
    back: '<path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/>',
    scale: '<path stroke-linecap="round" stroke-linejoin="round" d="M3 6l3 1m0 0l-3 9a5.002 5.002 0 006.001 0M6 7l3 9M6 7l6-2m6 2l3-1m-3 1l-3 9a5.002 5.002 0 006.001 0M18 7l3 9m-3-9l-6-2m0-2v2m0 16V5m0 16H9m3 0h3"/>',
    image: '<path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path stroke-linecap="round" d="M12 7v5l3 2"/>',
  };

  const MILESTONES = [
    { key: 'ordered',    label: 'PO Placed',     icon: 'doc' },
    { key: 'paid',       label: 'Payment',       icon: 'cash' },
    { key: 'packed',     label: 'Packed',        icon: 'box' },
    { key: 'in_transit', label: 'In Transit',    icon: 'truck' },
    { key: 'at_port',    label: 'At Port',       icon: 'anchor' },
    { key: 'shipped',    label: 'Cargo Shipped', icon: 'ship' },
    { key: 'cleared',    label: 'Cleared',       icon: 'shield' },
    { key: 'delivered',  label: 'Delivered',     icon: 'pin' },
  ];

  const STAGES = {
    ordered:    { label: 'PO Placed',     c: '#4338ca', bg: '#eef2ff' },
    paid:       { label: 'Paid',          c: '#7c3aed', bg: '#f5f3ff' },
    packed:     { label: 'Packed',        c: '#b45309', bg: '#fffbeb' },
    in_transit: { label: 'In Transit',    c: '#0369a1', bg: '#e0f2fe' },
    at_port:    { label: 'At Port',       c: '#0e7490', bg: '#ecfeff' },
    shipped:    { label: 'Cargo Shipped', c: '#1d4ed8', bg: '#eff6ff' },
    cleared:    { label: 'Cleared',       c: '#047857', bg: '#ecfdf5' },
    delivered:  { label: 'Delivered',     c: '#15803d', bg: '#dcfce7' },
    cancelled:  { label: 'Cancelled',     c: '#b91c1c', bg: '#fef2f2' },
  };

  const MONTHS = ['Jan','Feb','Mar','Apr','May','Jun','Jul','Aug','Sep','Oct','Nov','Dec'];
  const DAYS = ['Sun','Mon','Tue','Wed','Thu','Fri','Sat'];
  const pad = n => String(n).padStart(2, '0');

  /** 'Y-m-d' or 'Y-m-d H:i:s' → local Date, without any UTC shift. */
  function parse(s) {
    if (!s) return null;
    const m = String(s).match(/^(\d{4})-(\d{2})-(\d{2})(?:[ T](\d{2}):(\d{2}))?/);
    if (!m) return new Date(s);
    return new Date(+m[1], +m[2] - 1, +m[3], +(m[4] ?? 0), +(m[5] ?? 0));
  }
  const n = v => (v === null || v === undefined || v === '' || isNaN(+v)) ? null : +v;

  return {
    MILESTONES, STAGES,
    icon(name, cls = 'w-4 h-4') { return `<svg class="${cls}" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.9">${I[name] ?? ''}</svg>`; },
    stage(key) { return STAGES[key] ?? STAGES.ordered; },
    stageIndex(key) { return MILESTONES.findIndex(m => m.key === key); },

    inr(v, dp = 2) { const x = n(v); return x === null ? '—' : '₹ ' + x.toLocaleString('en-IN', { minimumFractionDigits: dp, maximumFractionDigits: dp }); },
    lkr(v, dp = 2) { const x = n(v); return x === null ? '—' : 'Rs. ' + x.toLocaleString('en-LK', { minimumFractionDigits: dp, maximumFractionDigits: dp }); },
    inrShort(v) {
      const x = n(v) ?? 0, a = Math.abs(x);
      if (a >= 1e7) return '₹ ' + (x / 1e7).toFixed(2) + ' Cr';
      if (a >= 1e5) return '₹ ' + (x / 1e5).toFixed(2) + ' L';
      return '₹ ' + Math.round(x).toLocaleString('en-IN');
    },
    lkrShort(v) {
      const x = n(v) ?? 0, a = Math.abs(x);
      if (a >= 1e9) return 'Rs. ' + (x / 1e9).toFixed(2) + 'B';
      if (a >= 1e6) return 'Rs. ' + (x / 1e6).toFixed(2) + 'M';
      if (a >= 1e3) return 'Rs. ' + (x / 1e3).toFixed(1) + 'K';
      return 'Rs. ' + Math.round(x).toLocaleString('en-LK');
    },
    num(v, dp = 2) { const x = n(v); return x === null ? '—' : x.toLocaleString('en-US', { minimumFractionDigits: 0, maximumFractionDigits: dp }); },
    rate(v) { const x = n(v); return x === null ? '—' : x.toLocaleString('en-US', { minimumFractionDigits: 4, maximumFractionDigits: 4 }); },

    date(s) { const d = parse(s); return d ? pad(d.getDate()) + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear() : '—'; },
    dateShort(s) { const d = parse(s); return d ? pad(d.getDate()) + '-' + MONTHS[d.getMonth()] + '-' + d.getFullYear() : ''; },
    time(s) { const d = parse(s); if (!d) return ''; let h = d.getHours(); const ap = h >= 12 ? 'PM' : 'AM'; h = h % 12 || 12; return h + ':' + pad(d.getMinutes()) + ' ' + ap; },
    /** "Tue 15 Dec 2026 · 6:05 PM" (time only when the value carries one). */
    stamp(s) {
      const d = parse(s); if (!d) return '—';
      const base = DAYS[d.getDay()] + ' ' + d.getDate() + ' ' + MONTHS[d.getMonth()] + ' ' + d.getFullYear();
      return /\d{2}:\d{2}/.test(String(s)) ? base + ' · ' + this.time(s) : base;
    },
    today() { const d = new Date(); return d.getFullYear() + '-' + pad(d.getMonth() + 1) + '-' + pad(d.getDate()); },
    nowLocal() { const d = new Date(); return this.today() + 'T' + pad(d.getHours()) + ':' + pad(d.getMinutes()); },
    toInput(s) { return s ? String(s).replace(' ', 'T').slice(0, 16) : ''; },
    daysBetween(a, b) { const x = parse(a), y = parse(b); return x && y ? Math.round((y - x) / 86400000) : null; },

    fileSize(b) { if (!b) return ''; if (b < 1024) return b + ' B'; if (b < 1048576) return (b / 1024).toFixed(0) + ' KB'; return (b / 1048576).toFixed(1) + ' MB'; },
    ext(name) { return (String(name).split('.').pop() || '').toUpperCase().slice(0, 4); },
    initials(s) { return String(s || '?').split(/\s+/).filter(Boolean).slice(0, 2).map(w => w[0]).join('').toUpperCase(); },

    async upload(orderId, file, category, extra = {}) {
      if (file.size > 20 * 1024 * 1024) { toast(escapeHtml(file.name) + ' is larger than 20 MB', 'error'); return null; }
      const fd = new FormData();
      fd.append('file', file);
      fd.append('category', category);
      Object.entries(extra).forEach(([k, v]) => { if (v !== null && v !== undefined) fd.append(k, v); });
      const r = await apiFetch('/imports/' + orderId + '/documents', { method: 'POST', body: fd });
      return r.json();
    },
  };
})();
</script>
@endpush
