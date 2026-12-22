@extends('layouts.app')
@section('title', 'Machine Imports')
@section('page-title', 'Machine Imports')
@section('page-desc', 'Import purchase orders from India to Sri Lanka — payments, shipment tracking and landed cost')

@section('imp-actions')
  <button class="ibtn pri" @click="openCreate()" x-show="meta?.can?.manage">
    <span x-html="IMP.icon('plus')"></span> New Import PO
  </button>
@endsection

@section('content')
@include('imports._shared')
<div class="imp" x-data="impIndex()" x-cloak>
  @include('imports._nav', ['active' => 'orders'])

  {{-- ═══ Hero ═══ --}}
  <div class="ihero mb-5">
    <div class="flex flex-wrap items-start justify-between gap-5">
      <div class="min-w-0">
        <div class="eyebrow">Machine Imports · India → Sri Lanka</div>
        <h1 class="text-[26px] font-extrabold tracking-tight mt-1.5 leading-tight">Procurement &amp; shipment control</h1>
      </div>
      <div class="glass min-w-[230px]">
        <div class="flex items-center justify-between gap-3">
          <div class="l">Today's rate</div>
          <button class="ibtn light sm icon" style="height:26px;width:26px" title="Refresh rate" @click="refreshRate()" :disabled="rateLoading">
            <span x-show="!rateLoading" x-html="IMP.icon('refresh', 'w-3.5 h-3.5')"></span>
            <span x-show="rateLoading" class="ispin" style="width:12px;height:12px"></span>
          </button>
        </div>
        <div class="v"><span class="text-[13px] font-semibold" style="color:rgba(255,255,255,.6)">1 INR =</span> <span x-text="rate.rate ? IMP.rate(rate.rate) : '—'"></span> <span class="text-[13px] font-semibold" style="color:rgba(255,255,255,.6)">LKR</span></div>
        <div class="s flex items-center gap-1.5">
          <span class="inline-block w-1.5 h-1.5 rounded-full" :style="'background:' + (rate.source === 'live' ? '#34d399' : '#fbbf24')"></span>
          <span x-text="rate.source === 'live' ? 'Live market rate' : (rate.source === 'saved' ? 'Last saved rate' : 'Rate unavailable')"></span>
          <span x-show="rate.date" x-text="'· ' + IMP.date(rate.date)"></span>
        </div>
      </div>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-6">
      <div class="glass"><div class="l">Active orders</div><div class="v" x-text="stats.active ?? 0"></div><div class="s" x-text="(stats.delivered ?? 0) + ' delivered'"></div></div>
      <div class="glass"><div class="l">On the move</div><div class="v" x-text="stats.in_transit ?? 0"></div><div class="s">In transit, at port or shipped</div></div>
      <div class="glass"><div class="l">Committed value</div><div class="v" x-text="IMP.lkrShort(stats.value_lkr)"></div><div class="s" x-text="IMP.inrShort(stats.value_inr) + ' at PO rates'"></div></div>
      <div class="glass"><div class="l">Balance to suppliers</div><div class="v" x-text="IMP.inrShort(stats.balance_inr)"></div><div class="s" x-text="rate.rate ? '≈ ' + IMP.lkrShort(stats.balance_inr * rate.rate) + ' today' : ''"></div></div>
    </div>
  </div>

  {{-- ═══ Stage tiles ═══ --}}
  <div class="flex gap-2 overflow-x-auto pb-1 mb-4 no-print">
    <template x-for="t in stageTiles()" :key="t.key">
      <button class="ikpi flex-shrink-0" style="padding:10px 14px;min-width:120px" :class="stage === t.key ? 'on' : ''" @click="stage = t.key; reload()">
        <div class="flex items-center gap-2">
          <span class="inline-flex w-6 h-6 rounded-lg items-center justify-content-center justify-center" :style="'background:' + t.bg + ';color:' + t.c" x-html="IMP.icon(t.icon, 'w-3.5 h-3.5')"></span>
          <span class="text-[18px] font-extrabold num" x-text="t.count"></span>
        </div>
        <div class="text-[11px] font-bold mt-1.5 imuted uppercase tracking-wider" x-text="t.label"></div>
      </button>
    </template>
  </div>

  {{-- ═══ Search ═══ --}}
  <div class="flex flex-wrap items-center gap-2 mb-4 no-print">
    <div class="isearch flex-1" style="min-width:240px;max-width:420px">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      <input class="iin" x-model="search" @input.debounce.350ms="reload()" placeholder="Search PO no, company, machine, tracking no…">
    </div>
    <select class="iin" style="width:auto;min-width:200px" x-model="supplierId" @change="reload()">
      <option value="">All companies</option>
      <template x-for="s in meta?.suppliers ?? []" :key="s.id"><option :value="s.id" x-text="s.name"></option></template>
    </select>
    <div class="flex-1"></div>
    <div class="text-[12.5px] imuted" x-text="pg.total + ' order' + (pg.total === 1 ? '' : 's')"></div>
  </div>

  {{-- ═══ Orders ═══ --}}
  <div class="flex flex-col gap-3">
    <template x-if="loading && !rows.length">
      <div class="flex flex-col gap-3"><div class="iskel h-[104px]"></div><div class="iskel h-[104px]"></div><div class="iskel h-[104px]"></div></div>
    </template>

    <template x-for="o in rows" :key="o.id">
      <a class="icard block p-4 transition hover:-translate-y-0.5" style="text-decoration:none;color:inherit" :href="BASE + '/imports/' + o.id">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-4">
          {{-- Identity --}}
          <div class="flex items-center gap-3 min-w-[230px] flex-1 lg:flex-none lg:w-[270px]">
            <div class="w-11 h-11 rounded-[14px] flex items-center justify-center text-white text-[13px] font-extrabold flex-shrink-0" style="background:linear-gradient(135deg,#0b1d33,#065f46)" x-text="IMP.initials(o.supplier?.name)"></div>
            <div class="min-w-0">
              <div class="flex items-center gap-1.5"><span class="itag" x-text="o.po_no"></span>
                <span class="ibadge" :style="'background:' + IMP.stage(o.stage).bg + ';color:' + IMP.stage(o.stage).c"><span class="dot"></span><span x-text="IMP.stage(o.stage).label"></span></span>
              </div>
              <div class="font-bold text-[14px] truncate mt-1" x-text="o.supplier?.name ?? '—'"></div>
              <div class="text-[11.5px] imuted" x-text="IMP.date(o.po_at) + (o.supplier?.city ? ' · ' + o.supplier.city : '')"></div>
            </div>
          </div>

          {{-- Machines + tracker --}}
          <div class="flex-1 min-w-[280px]">
            <div class="flex flex-wrap gap-1.5 mb-3">
              <template x-for="it in o.items.slice(0, 3)" :key="it.id">
                <span class="ibadge" style="background:var(--i-soft);color:var(--i-ink2);border:1px solid var(--i-line)"><span x-text="it.name"></span><span class="imuted" x-show="it.qty > 1" x-text="'× ' + it.qty"></span></span>
              </template>
              <span class="ibadge imuted" x-show="o.items.length > 3" x-text="'+' + (o.items.length - 3) + ' more'"></span>
              <span class="text-[12px] imuted italic" x-show="!o.items.length">No machines added yet</span>
            </div>
            <div class="imini">
              <template x-for="(m, i) in IMP.MILESTONES" :key="m.key">
                <div class="contents">
                  <b x-show="i > 0" :class="reached(o, i) ? 'on' : ''"></b>
                  <i :class="currentIdx(o) === i ? 'cur' : (reached(o, i) ? 'on' : '')" :title="m.label + (o.milestones[m.key] ? ' · ' + IMP.date(o.milestones[m.key]) : '')"></i>
                </div>
              </template>
            </div>
            <div class="flex justify-between text-[11px] mt-1.5">
              <span class="font-bold" style="color:var(--i-acc)" x-text="lastEvent(o)"></span>
              <span class="imuted" x-show="o.tracking_no" x-text="'Tracking ' + o.tracking_no"></span>
            </div>
          </div>

          {{-- Money --}}
          <div class="w-full sm:w-[210px] sm:text-right">
            <div class="text-[16px] font-extrabold num" x-text="IMP.inr(o.value_inr, 0)"></div>
            <div class="text-[12px] imuted num" x-text="IMP.lkr(o.value_lkr, 0) + ' @ ' + IMP.rate(o.rate_inr_lkr)"></div>
            <div class="ibar mt-2"><div :style="'width:' + paidPct(o) + '%'"></div></div>
            <div class="text-[11px] mt-1 imuted num" x-text="paidPct(o) >= 100 ? 'Fully paid' : (paidPct(o) > 0 ? paidPct(o) + '% paid' : 'Not paid yet')"></div>
          </div>
        </div>
      </a>
    </template>

    <div class="icard iempty" x-show="!loading && !rows.length">
      <div class="art" x-html="IMP.icon('ship', 'w-8 h-8')"></div>
      <h4 x-text="search || stage || supplierId ? 'No orders match' : 'No import orders yet'"></h4>
      <p class="text-[13px]" x-text="search || stage || supplierId ? 'Try a different search or stage.' : 'Raise your first import PO — pick the supplier, attach their proforma, and track it all the way to Colombo.'"></p>
      <button class="ibtn pri mt-4" @click="openCreate()" x-show="meta?.can?.manage && !search && !stage && !supplierId"><span x-html="IMP.icon('plus')"></span> New Import PO</button>
    </div>

    <div class="flex items-center justify-center gap-2 py-2" x-show="pg.last > 1">
      <button class="ibtn sm icon" :disabled="page <= 1" @click="page--; load()">‹</button>
      <span class="text-[12.5px] font-bold px-2" x-text="page + ' / ' + pg.last"></span>
      <button class="ibtn sm icon" :disabled="page >= pg.last" @click="page++; load()">›</button>
    </div>
  </div>

  {{-- ═══ New PO modal ═══ --}}
  <template x-if="create.open">
    <div>
      <div class="ibackdrop" @click="create.open = false"></div>
      <div class="imodal-wrap" @keydown.escape.window="create.open = false">
        <div class="imodal lg" @click.stop>
          <div class="imodal-hd">
            <div>
              <div class="text-[11px] font-extrabold tracking-[.14em] uppercase" style="color:var(--i-acc)">Step 1 · 2</div>
              <h3>New import purchase order</h3>
              <p>Date, supplier company and their proforma. Machines, payments and shipping come next.</p>
            </div>
            <button class="ix" @click="create.open = false" x-html="IMP.icon('x', 'w-5 h-5')"></button>
          </div>
          <div class="imodal-bd">
            <div class="isec">Purchase order</div>
            <div class="grid sm:grid-cols-2 gap-4">
              <div>
                <label class="ilbl">PO date &amp; time <span class="req">*</span></label>
                <input type="datetime-local" class="iin" x-model="create.f.po_at">
              </div>
              <div>
                <label class="ilbl">Exchange rate <span class="req">*</span></label>
                <div class="iaddon r"><input type="number" step="0.0001" min="0" class="iin num" x-model="create.f.rate_inr_lkr" @input="create.f.rate_source = 'manual'"><span>LKR</span></div>
                <div class="ihint">
                  1 INR in LKR ·
                  <template x-if="rate.rate"><button type="button" class="font-bold underline" style="color:var(--i-acc)" @click="create.f.rate_inr_lkr = rate.rate; create.f.rate_source = rate.source === 'live' ? 'live' : 'saved'" x-text="(rate.source === 'live' ? 'live ' : 'saved ') + IMP.rate(rate.rate)"></button></template>
                  <template x-if="!rate.rate"><span>enter today's rate</span></template>
                </div>
              </div>
            </div>

            <div class="isec">Supplier company</div>
            <div x-show="!create.newCo">
              <label class="ilbl">Company <span class="req">*</span></label>
              <div class="relative" @click.outside="create.dd = false">
                <div class="isearch">
                  <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
                  <input class="iin" x-model="create.q" @focus="create.dd = true" @input="create.dd = true; create.f.supplier_id = ''" placeholder="Search companies…">
                </div>
                <div class="absolute left-0 right-0 mt-1 icard overflow-hidden z-10" style="max-height:240px;overflow-y:auto;box-shadow:var(--i-sh2)" x-show="create.dd">
                  <template x-for="s in filteredSuppliers()" :key="s.id">
                    <button type="button" class="w-full text-left px-3 py-2.5 flex items-center gap-3 hover:bg-[var(--i-soft)]" @click="pickSupplier(s)">
                      <span class="w-8 h-8 rounded-[10px] flex items-center justify-center text-[11px] font-extrabold text-white flex-shrink-0" style="background:linear-gradient(135deg,#0b1d33,#065f46)" x-text="IMP.initials(s.name)"></span>
                      <span class="min-w-0"><span class="block text-[13px] font-bold truncate" x-text="s.name"></span><span class="block text-[11.5px] imuted truncate" x-text="[s.city, s.state, s.contact_person].filter(Boolean).join(' · ') || '—'"></span></span>
                    </button>
                  </template>
                  <div class="px-3 py-3 text-[12.5px] imuted" x-show="!filteredSuppliers().length">No company found.</div>
                  <button type="button" class="w-full text-left px-3 py-2.5 text-[13px] font-bold flex items-center gap-2" style="color:var(--i-acc);border-top:1px solid var(--i-line)" @click="startNewCompany()">
                    <span x-html="IMP.icon('plus')"></span> <span x-text="create.q ? 'Add “' + create.q + '” as a new company' : 'Add a new company'"></span>
                  </button>
                </div>
              </div>
            </div>
            <div x-show="create.newCo" class="rounded-[14px] p-4" style="background:var(--i-acc-soft);border:1px solid #a7f3d0">
              <div class="flex items-center justify-between mb-3">
                <div class="text-[13px] font-extrabold flex items-center gap-2"><span x-html="IMP.icon('building')"></span> New company</div>
                <button type="button" class="text-[12px] font-bold underline imuted" @click="create.newCo = false">Choose existing instead</button>
              </div>
              <div class="grid sm:grid-cols-2 gap-3">
                <div class="sm:col-span-2"><label class="ilbl">Company name <span class="req">*</span></label><input class="iin" x-model="create.co.name" placeholder="e.g. Shree Ganesh Engineering Pvt Ltd"></div>
                <div><label class="ilbl">Contact person</label><input class="iin" x-model="create.co.contact_person"></div>
                <div><label class="ilbl">Phone / WhatsApp</label><input class="iin" x-model="create.co.phone" placeholder="+91 …"></div>
                <div><label class="ilbl">City</label><input class="iin" x-model="create.co.city" placeholder="Ahmedabad"></div>
                <div><label class="ilbl">State</label><input class="iin" x-model="create.co.state" placeholder="Gujarat"></div>
              </div>
              <div class="ihint">More details — GST, bank, address — can be added later under Companies.</div>
            </div>

            <div class="isec">Supplier proforma invoice</div>
            <div class="grid sm:grid-cols-2 gap-4 mb-3">
              <div><label class="ilbl">Proforma invoice no.</label><input class="iin" x-model="create.f.supplier_ref" placeholder="PI/2026/0142"></div>
              <div><label class="ilbl">Proforma date</label><input type="date" class="iin" x-model="create.f.proforma_date"></div>
            </div>
            <label class="idrop" :class="create.over ? 'over' : ''" @dragover.prevent="create.over = true" @dragleave="create.over = false" @drop.prevent="create.over = false; addFiles($event.dataTransfer.files)">
              <input type="file" class="hidden" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.doc,.docx,.xls,.xlsx" @change="addFiles($event.target.files); $event.target.value = ''">
              <div class="flex items-center justify-center gap-2" style="color:var(--i-acc)" x-html="IMP.icon('upload', 'w-5 h-5')"></div>
              <div class="t mt-1">Drop the proforma here, or click to choose</div>
              <div class="s">PDF, image, Word or Excel · up to 20 MB each</div>
            </label>
            <div class="ifiles mt-3" x-show="create.files.length">
              <template x-for="(f, i) in create.files" :key="i">
                <div class="ifile"><div class="th" x-text="IMP.ext(f.name)"></div><div class="min-w-0"><div class="nm" x-text="f.name"></div><div class="sz" x-text="IMP.fileSize(f.size)"></div></div><button type="button" class="x" @click="create.files.splice(i, 1)" x-html="IMP.icon('x', 'w-3.5 h-3.5')"></button></div>
              </template>
            </div>

            <div class="isec">Payment terms</div>
            <div class="flex flex-wrap items-center gap-3">
              <div class="iseg">
                <button type="button" :class="create.f.payment_terms === 'advance_balance' ? 'on' : ''" @click="create.f.payment_terms = 'advance_balance'">Advance + balance</button>
                <button type="button" :class="create.f.payment_terms === 'full' ? 'on' : ''" @click="create.f.payment_terms = 'full'">Full payment</button>
              </div>
              <div class="iaddon r" style="width:150px" x-show="create.f.payment_terms === 'advance_balance'">
                <input type="number" min="0" max="100" step="1" class="iin num" x-model="create.f.advance_percent" placeholder="Advance"><span>%</span>
              </div>
            </div>

            <div class="isec">Notes</div>
            <textarea class="iin" rows="2" x-model="create.f.notes" placeholder="Anything worth remembering about this order…"></textarea>

            <div class="ierr mt-4" x-show="create.error" x-text="create.error"></div>
          </div>
          <div class="imodal-ft">
            <button class="ibtn" @click="create.open = false">Cancel</button>
            <button class="ibtn pri" @click="submitCreate()" :disabled="create.saving">
              <span class="ispin" x-show="create.saving"></span>
              <span x-text="create.saving ? create.progress : 'Create PO & add machines →'"></span>
            </button>
          </div>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection

@push('scripts')
<script>
function impIndex() {
  return {
    meta: null, rate: {}, rateLoading: false,
    rows: [], stats: {}, loading: true,
    search: '', stage: '', supplierId: '', page: 1, pg: { total: 0, last: 1 },
    create: { open: false },

    async init() {
      const qs = new URLSearchParams(location.search);
      if (qs.get('supplier')) this.supplierId = qs.get('supplier');
      const [meta] = await Promise.all([apiFetch('/imports/meta').then(r => r.json()), this.load()]);
      this.meta = meta; this.rate = meta.rate ?? {};
      if (qs.get('new') === '1' && meta.can.manage) this.openCreate();
    },
    reload() { this.page = 1; this.load(); },
    async load() {
      this.loading = true;
      const p = new URLSearchParams({ page: this.page, per_page: 20 });
      if (this.search) p.set('search', this.search);
      if (this.stage) p.set('stage', this.stage);
      if (this.supplierId) p.set('supplier_id', this.supplierId);
      try {
        const d = await apiFetch('/imports?' + p).then(r => r.json());
        this.rows = d.orders.data; this.stats = d.stats;
        this.pg = { total: d.orders.total, last: d.orders.last_page };
      } finally { this.loading = false; }
    },
    async refreshRate() {
      this.rateLoading = true;
      try { this.rate = await apiFetch('/imports/rate?refresh=1').then(r => r.json()); toast('Rate refreshed'); }
      finally { this.rateLoading = false; }
    },

    stageTiles() {
      const by = this.stats.by_stage ?? {};
      const all = { key: '', label: 'All orders', icon: 'clipboard', c: '#0b1220', bg: '#e2e8f0', count: this.stats.total ?? 0 };
      const active = { key: 'active', label: 'Active', icon: 'clock', c: '#047857', bg: '#d1fae5', count: this.stats.active ?? 0 };
      const ms = IMP.MILESTONES.map(m => ({ key: m.key, label: m.label, icon: m.icon, c: IMP.stage(m.key).c, bg: IMP.stage(m.key).bg, count: by[m.key] ?? 0 }));
      const out = [all, active, ...ms];
      if (by.cancelled) out.push({ key: 'cancelled', label: 'Cancelled', icon: 'x', c: '#b91c1c', bg: '#fef2f2', count: by.cancelled });
      return out;
    },
    currentIdx(o) { return o.stage === 'cancelled' ? -1 : IMP.stageIndex(o.stage); },
    reached(o, i) { return !!o.milestones[IMP.MILESTONES[i].key]; },
    lastEvent(o) {
      if (o.stage === 'cancelled') return 'Cancelled';
      const i = IMP.stageIndex(o.stage), m = IMP.MILESTONES[i];
      return m.label + (o.milestones[m.key] ? ' · ' + IMP.date(o.milestones[m.key]) : '');
    },
    paidPct(o) { return o.value_inr > 0 ? Math.min(100, Math.round(o.paid_inr / o.value_inr * 100)) : 0; },

    // ── Create ──
    openCreate() {
      this.create = {
        open: true, saving: false, progress: '', error: '', dd: false, q: '', newCo: false, over: false, files: [],
        co: { name: '', contact_person: '', phone: '', city: '', state: '' },
        f: { po_at: IMP.nowLocal(), supplier_id: '', supplier_ref: '', proforma_date: '', rate_inr_lkr: this.rate.rate ?? '',
             rate_source: this.rate.source === 'live' ? 'live' : (this.rate.rate ? 'saved' : 'manual'), payment_terms: 'advance_balance', advance_percent: 30, notes: '' },
      };
    },
    filteredSuppliers() {
      const q = (this.create.q || '').toLowerCase().trim();
      const list = this.meta?.suppliers ?? [];
      return q ? list.filter(s => [s.name, s.city, s.contact_person].join(' ').toLowerCase().includes(q)) : list;
    },
    pickSupplier(s) { this.create.f.supplier_id = s.id; this.create.q = s.name; this.create.dd = false; },
    startNewCompany() { this.create.newCo = true; this.create.dd = false; this.create.co.name = this.create.q; this.create.f.supplier_id = ''; },
    addFiles(list) { Array.from(list || []).forEach(f => this.create.files.push(f)); },

    async submitCreate() {
      const c = this.create; c.error = '';
      if (!c.f.po_at) return c.error = 'Pick the PO date and time.';
      if (!(+c.f.rate_inr_lkr > 0)) return c.error = 'Enter the INR → LKR exchange rate.';
      if (c.newCo && !c.co.name.trim()) return c.error = 'Enter the new company\'s name.';
      if (!c.newCo && !c.f.supplier_id) return c.error = 'Choose the supplier company, or add a new one.';

      c.saving = true;
      try {
        if (c.newCo) {
          c.progress = 'Saving company…';
          const s = await apiFetch('/imports/suppliers', { method: 'POST', body: JSON.stringify(c.co) }).then(r => r.json());
          c.f.supplier_id = s.id;
          this.meta.suppliers.push(s);
          c.newCo = false; c.q = s.name; // a retry after a later failure reuses it, not a duplicate
        }
        c.progress = 'Creating PO…';
        const body = { ...c.f, po_at: c.f.po_at.replace('T', ' '), advance_percent: c.f.payment_terms === 'full' ? null : (c.f.advance_percent || null),
                       rate_date: IMP.today(), proforma_date: c.f.proforma_date || null };
        const d = await apiFetch('/imports', { method: 'POST', body: JSON.stringify(body) }).then(r => r.json());
        for (let i = 0; i < c.files.length; i++) {
          c.progress = 'Uploading proforma ' + (i + 1) + '/' + c.files.length + '…';
          await IMP.upload(d.order.id, c.files[i], 'proforma');
        }
        toast(d.order.po_no + ' created');
        window.location.href = BASE + '/imports/' + d.order.id + '?step=machines';
      } catch (e) {
        c.error = e.message; c.saving = false;
      }
    },
  };
}
</script>
@endpush
