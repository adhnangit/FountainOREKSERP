@extends('layouts.app')
@section('title', 'Import PO')
@section('page-title', 'Machine Imports')
@section('page-desc', 'Import purchase order — tracking, payments and landed cost')

@section('imp-actions')
  <template x-if="order">
    <div class="flex items-center gap-2">
      <button class="ibtn" @click="printSummary()"><span x-html="IMP.icon('print')"></span> Print summary</button>
      <button class="ibtn" x-show="can.manage" @click="toggleCancel()" x-text="order.cancelled_at ? 'Restore order' : 'Cancel order'"></button>
      <button class="ibtn danger icon" x-show="can.delete" @click="destroy()" title="Delete order" x-html="IMP.icon('trash')"></button>
    </div>
  </template>
@endsection

@section('content')
@include('imports._shared')
<div class="imp" x-data="impOrder({{ (int) request()->route('id') }})" x-cloak>
  @include('imports._nav', ['active' => 'orders'])

  <template x-if="loading">
    <div class="flex flex-col gap-4"><div class="iskel h-[150px]"></div><div class="iskel h-[260px]"></div><div class="iskel h-[400px]"></div></div>
  </template>

  <template x-if="!loading && !order">
    <div class="icard iempty"><div class="art" x-html="IMP.icon('x', 'w-8 h-8')"></div><h4>Order not found</h4><p class="text-[13px]">It may have been deleted.</p><a class="ibtn mt-4" href="{{ url('/imports') }}">Back to import orders</a></div>
  </template>

  <template x-if="order">
  <div>
    {{-- ═══════════════ HERO ═══════════════ --}}
    <div class="ihero mb-5">
      <div class="flex flex-wrap items-start justify-between gap-5">
        <div class="min-w-0">
          <a href="{{ url('/imports') }}" class="no-print inline-flex items-center gap-1 text-[12px] font-bold mb-3" style="color:rgba(255,255,255,.6);text-decoration:none"><span x-html="IMP.icon('back', 'w-3.5 h-3.5')"></span> All import orders</a>
          <div class="flex flex-wrap items-center gap-2">
            <span class="eyebrow" x-text="'Import PO · ' + order.po_no"></span>
            <span class="ibadge" :style="'background:' + IMP.stage(order.stage).bg + ';color:' + IMP.stage(order.stage).c"><span class="dot"></span><span x-text="IMP.stage(order.stage).label"></span></span>
          </div>
          <h1 class="text-[26px] font-extrabold tracking-tight mt-1.5 leading-tight" x-text="order.supplier?.name ?? 'No supplier'"></h1>
          <div class="text-[13px] mt-1" style="color:rgba(255,255,255,.65)">
            <span x-text="IMP.stamp(order.po_at)"></span>
            <span x-show="order.supplier_ref" x-text="' · Proforma ' + order.supplier_ref"></span>
            <span x-show="order.supplier?.city" x-text="' · ' + [order.supplier?.city, order.supplier?.state].filter(Boolean).join(', ')"></span>
          </div>
        </div>
        <div class="glass">
          <div class="l">PO exchange rate</div>
          <div class="v"><span class="text-[13px] font-semibold" style="color:rgba(255,255,255,.6)">1 INR =</span> <span x-text="IMP.rate(order.rate_inr_lkr)"></span> <span class="text-[13px] font-semibold" style="color:rgba(255,255,255,.6)">LKR</span></div>
          <div class="s" x-text="({ live: 'Live rate', saved: 'Saved rate', market: 'Market rate' }[order.rate_source] ?? 'Manual rate') + (order.rate_date ? ' · ' + IMP.date(order.rate_date) : '')"></div>
        </div>
      </div>
      <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 mt-6">
        <div class="glass"><div class="l">Supplier value</div><div class="v" x-text="IMP.inr(summary.supplier_inr, 0)"></div><div class="s" x-text="IMP.lkr(summary.supplier_lkr_po, 0) + ' at PO rate'"></div></div>
        <div class="glass"><div class="l">Paid to supplier</div><div class="v" x-text="IMP.inr(summary.paid_inr, 0)"></div><div class="s" x-text="summary.paid_percent + '% · ' + IMP.lkr(summary.paid_lkr, 0)"></div></div>
        <div class="glass"><div class="l">Balance due</div><div class="v" x-text="IMP.inr(Math.max(0, summary.balance_inr), 0)"></div><div class="s" x-text="summary.balance_inr < 0 ? 'Overpaid ' + IMP.inr(-summary.balance_inr, 0) : '≈ ' + IMP.lkr(summary.balance_lkr, 0)"></div></div>
        <div class="glass" style="background:rgba(245,158,11,.14);border-color:rgba(251,191,36,.35)"><div class="l" style="color:#fcd34d">Landed cost</div><div class="v" x-text="IMP.lkr(summary.landed_lkr, 0)"></div><div class="s" x-text="summary.units + ' unit' + (summary.units === 1 ? '' : 's') + ' · all costs in'"></div></div>
      </div>
    </div>

    <div class="iwarn mb-4 flex items-center gap-2" x-show="order.cancelled_at">
      <span x-html="IMP.icon('x')"></span>
      <span>This order was cancelled on <b x-text="IMP.stamp(order.cancelled_at)"></b>. Restore it to continue tracking.</span>
    </div>

    {{-- ═══════════════ SHIPMENT TRACKING ═══════════════ --}}
    <div class="icard overflow-hidden mb-5">
      <div class="flex items-center justify-between gap-3 px-5 py-3" style="background:linear-gradient(135deg,#064e3b,#047857 55%,#059669);color:#fff">
        <div class="flex items-center gap-2.5 text-[13px] font-extrabold tracking-[.14em] uppercase"><span x-html="IMP.icon('truck', 'w-5 h-5')"></span> Shipment tracking</div>
        <div class="flex items-center gap-2 no-print">
          <a class="ibtn light sm" x-show="order.tracking_url" :href="order.tracking_url" target="_blank" rel="noopener"><span x-html="IMP.icon('link', 'w-3.5 h-3.5')"></span> Track on carrier site</a>
          <button class="ibtn light sm" x-show="can.manage" @click="openEvent()"><span x-html="IMP.icon('plus', 'w-3.5 h-3.5')"></span> Add update</button>
        </div>
      </div>
      <div class="grid sm:grid-cols-3 gap-3 px-5 py-3 text-[11.5px] font-bold uppercase tracking-wider" style="background:var(--i-soft);border-bottom:1px solid var(--i-line);color:var(--i-ink2)">
        <div class="flex items-center gap-2"><span x-html="IMP.icon('doc', 'w-4 h-4')" style="color:var(--i-acc)"></span> PO number · <span class="num" style="color:var(--i-ink)" x-text="order.po_no"></span></div>
        <div class="flex items-center gap-2 sm:justify-center"><span x-html="IMP.icon('pin', 'w-4 h-4')" style="color:var(--i-acc)"></span> Origin · <span style="color:var(--i-ink)" x-text="origin()"></span></div>
        <div class="flex items-center gap-2 sm:justify-end"><span x-html="IMP.icon('pin', 'w-4 h-4')" style="color:var(--i-acc)"></span> Destination · <span style="color:var(--i-ink)" x-text="order.delivered_to || 'Sri Lanka'"></span></div>
      </div>

      <div class="px-5 pt-6 pb-3">
        <div class="itrk-wrap">
          <div class="itrk" :class="order.cancelled_at ? 'itrk-cancel' : ''">
            <template x-for="(m, i) in IMP.MILESTONES" :key="m.key">
              <div class="itrk-step" :class="nodeState(i)">
                <div class="itrk-node" x-html="IMP.icon(m.icon, '')"></div>
                <div class="itrk-lbl" x-text="m.label"></div>
                <div class="itrk-date" x-text="milestones[m.key] ? IMP.dateShort(milestones[m.key]) : ''"></div>
              </div>
            </template>
          </div>
        </div>
        <div class="flex flex-wrap items-center justify-between gap-3 mt-4 text-[12.5px]">
          <div class="flex flex-wrap items-center gap-x-5 gap-y-1">
            <span x-show="order.transporter_name"><span class="imuted">Carrier</span> <b x-text="order.transporter_name"></b></span>
            <span x-show="order.tracking_no" class="inline-flex items-center gap-1.5"><span class="imuted">Tracking no</span> <b class="num" x-text="order.tracking_no"></b>
              <button class="ibtn ghost sm icon no-print" style="height:22px;width:22px" title="Copy" @click="copy(order.tracking_no)" x-html="IMP.icon('copy', 'w-3.5 h-3.5')"></button></span>
            <span x-show="order.cargo_ref"><span class="imuted">B/L · AWB</span> <b x-text="order.cargo_ref"></b></span>
          </div>
          <span class="imuted" x-show="transitDays() !== null" x-text="transitDays() + ' days since PO'"></span>
        </div>
      </div>

      <div class="overflow-x-auto" style="border-top:1px solid var(--i-line)">
        <table class="itable">
          <thead><tr><th style="width:19%">Status</th><th style="width:19%">Date</th><th>Event</th><th class="text-right" style="width:17%">Payment</th><th class="no-print"></th></tr></thead>
          <tbody>
            <template x-for="(e, i) in timeline().slice(0, showAllEvents ? 999 : 5)" :key="i + e.status">
              <tr>
                <td class="font-bold text-[12.5px] tracking-wide">
                  <span class="inline-flex items-center gap-2"><span class="w-2 h-2 rounded-full" :style="'background:' + (e.manual ? '#6366f1' : '#10b981')"></span><span x-text="e.status"></span></span>
                </td>
                <td class="num text-[12.5px] font-semibold" style="color:var(--i-acc)" x-text="IMP.stamp(e.at)"></td>
                <td class="text-[13px]">
                  <span x-text="e.text"></span>
                  <span class="imuted" x-show="e.location" x-text="' · ' + e.location"></span>
                  <span class="imuted text-[11px]" x-show="e.by" x-text="' — ' + e.by"></span>
                </td>
                <td class="text-right whitespace-nowrap">
                  <template x-if="e.pay">
                    <div>
                      <div class="num font-bold text-[13px]" :style="e.pay.info ? 'color:var(--i-ink3)' : ''" x-text="e.pay.inr > 0 ? IMP.inr(e.pay.inr) : IMP.lkr(e.pay.lkr, 0)"></div>
                      <div class="text-[11px] imuted" x-text="[e.pay.inr > 0 ? IMP.lkr(e.pay.lkr, 0) : '', e.pay.note].filter(Boolean).join(' · ')"></div>
                    </div>
                  </template>
                  <span class="imuted" x-show="!e.pay">—</span>
                </td>
                <td class="text-right no-print"><button class="ibtn ghost sm icon" x-show="e.manual && can.delete" @click="removeEvent(e.id)" title="Remove update" x-html="IMP.icon('trash', 'w-3.5 h-3.5')"></button></td>
              </tr>
            </template>
          </tbody>
          <tfoot x-show="spentSoFar() > 0">
            <tr style="border-top:1px solid var(--i-line);background:var(--i-soft)">
              <td colspan="3" class="text-[12px] font-bold tracking-wide">TOTAL SPENT SO FAR <span class="font-normal imuted normal-case tracking-normal">· supplier payments, bank charges, transport, port, freight, clearance &amp; delivery</span></td>
              <td class="text-right num font-extrabold text-[14px]" style="color:var(--i-acc)" x-text="IMP.lkr(spentSoFar(), 0)"></td>
              <td class="no-print"></td>
            </tr>
          </tfoot>
        </table>
        <div class="text-center py-2.5 no-print" style="border-top:1px solid var(--i-line)" x-show="timeline().length > 5">
          <button class="text-[12.5px] font-bold" style="color:var(--i-acc)" @click="showAllEvents = !showAllEvents" x-text="showAllEvents ? 'Show less' : 'Show all ' + timeline().length + ' events'"></button>
        </div>
      </div>
    </div>

    {{-- ═══════════════ WORKSPACE ═══════════════ --}}
    <div class="grid gap-5 lg:grid-cols-[250px_1fr] items-start">
      {{-- Step rail --}}
      <div class="icard no-print lg:sticky lg:top-0">
        <div class="px-4 pt-4 pb-1 text-[10.5px] font-extrabold tracking-[.14em] uppercase imuted">Procurement steps</div>
        <div class="irail">
          <template x-for="s in steps" :key="s.key">
            <button class="irail-item" :class="[step === s.key ? 'on' : '', 'st-' + stepState(s.key), s.final ? 'final' : '']" @click="go(s.key)">
              <span class="n">
                <template x-if="s.final"><span x-html="IMP.icon('star', 'w-3.5 h-3.5')"></span></template>
                <template x-if="!s.final && stepState(s.key) === 'done'"><span x-html="IMP.icon('check', 'w-3.5 h-3.5')"></span></template>
                <template x-if="!s.final && stepState(s.key) !== 'done'"><span x-text="s.n"></span></template>
              </span>
              <span class="min-w-0"><span class="t block" x-text="s.t"></span><span class="s block truncate" x-text="stepSub(s.key)"></span></span>
            </button>
          </template>
        </div>
      </div>

      {{-- Panels --}}
      <div class="icard icard-bd min-w-0">
        <fieldset :disabled="!can.manage" class="min-w-0">

        {{-- ── 1. Purchase order ── --}}
        <section x-show="step === 'po'">
          <div class="ipanel-hd"><div><div class="k">Step 1</div><h2>Purchase order</h2><p>When the order was placed and the INR → LKR rate every price on it converts at.</p></div></div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="ilbl">PO number</label><input class="iin num" :value="order.po_no" readonly></div>
            <div><label class="ilbl">PO date &amp; time <span class="req">*</span></label><input type="datetime-local" class="iin" x-model="f.po_at"></div>
            <div>
              <label class="ilbl">Exchange rate — 1 INR in LKR <span class="req">*</span></label>
              <div class="iaddon r"><input type="number" step="0.0001" min="0" class="iin num" x-model="f.rate_inr_lkr" @input="f.rate_source = 'manual'"><span>LKR</span></div>
              <div class="ihint flex flex-wrap items-center gap-x-2">
                <span x-text="'Source: ' + ({ live: 'live market rate', saved: 'last saved rate', market: 'market rate on the PO date', manual: 'entered manually' }[f.rate_source] ?? f.rate_source)"></span>
                <button type="button" class="font-bold underline" style="color:var(--i-acc)" x-show="dayRate(poDate()) && +f.rate_inr_lkr !== dayRate(poDate())" @click="usePoDateRate()" x-text="'Use the ' + IMP.date(poDate()) + ' rate ' + IMP.rate(dayRate(poDate()))"></button>
              </div>
            </div>
            <div><label class="ilbl">Rate date</label><input type="date" class="iin" x-model="f.rate_date"></div>
            <div class="sm:col-span-2"><label class="ilbl">Notes</label><textarea class="iin" rows="3" x-model="f.notes" placeholder="Anything worth remembering about this order…"></textarea></div>
          </div>
          <div class="inote mt-4">The PO rate values the machine prices and any balance not yet paid. Every payment keeps the rate of the day it was made — supplier payments, transport and port charges each have their own rate.</div>
          <div class="text-[12px] imuted mt-3" x-show="order.creator" x-text="'Raised by ' + order.creator?.name + ' · ' + IMP.date(order.created_at)"></div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['po_at', 'rate_inr_lkr', 'rate_date', 'rate_source', 'notes'], 'Purchase order saved', 'company')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 2. Company & proforma ── --}}
        <section x-show="step === 'company'">
          <div class="ipanel-hd"><div><div class="k">Step 2</div><h2>Company &amp; proforma invoice</h2><p>Who we are buying from, and the proforma invoice they sent.</p></div></div>

          <div class="isec">Supplier company</div>
          <div class="grid sm:grid-cols-[1fr_auto] gap-3 items-end" x-show="!newCo.open">
            <div><label class="ilbl">Company <span class="req">*</span></label>
              <select class="iin" x-model="f.supplier_id">
                <template x-for="s in suppliers()" :key="s.id"><option :value="String(s.id)" x-text="s.name + (s.city ? ' — ' + s.city : '')" :selected="String(s.id) === String(f.supplier_id)"></option></template>
              </select>
            </div>
            <button type="button" class="ibtn no-print" x-show="can.manage" @click="newCo = { open: true, name: '', contact_person: '', phone: '', city: '', state: '' }"><span x-html="IMP.icon('plus')"></span> New company</button>
          </div>
          <div x-show="newCo.open" class="rounded-[14px] p-4" style="background:var(--i-acc-soft);border:1px solid #a7f3d0">
            <div class="text-[13px] font-extrabold mb-3 flex items-center gap-2"><span x-html="IMP.icon('building')"></span> New company</div>
            <div class="grid sm:grid-cols-2 gap-3">
              <div class="sm:col-span-2"><label class="ilbl">Company name <span class="req">*</span></label><input class="iin" x-model="newCo.name"></div>
              <div><label class="ilbl">Contact person</label><input class="iin" x-model="newCo.contact_person"></div>
              <div><label class="ilbl">Phone / WhatsApp</label><input class="iin" x-model="newCo.phone"></div>
              <div><label class="ilbl">City</label><input class="iin" x-model="newCo.city"></div>
              <div><label class="ilbl">State</label><input class="iin" x-model="newCo.state"></div>
            </div>
            <div class="flex justify-end gap-2 mt-3"><button type="button" class="ibtn" @click="newCo.open = false">Cancel</button><button type="button" class="ibtn pri" @click="saveNewCompany()">Add &amp; select</button></div>
          </div>

          <template x-if="selectedSupplier()">
            <div class="mt-4 rounded-[16px] p-4 flex flex-wrap gap-4" style="border:1px solid var(--i-line);background:var(--i-soft)">
              <div class="w-12 h-12 rounded-[14px] flex items-center justify-center text-white text-[14px] font-extrabold flex-shrink-0" style="background:linear-gradient(135deg,#0b1d33,#065f46)" x-text="IMP.initials(selectedSupplier().name)"></div>
              <div class="flex-1 min-w-[220px]">
                <div class="font-extrabold text-[15px]" x-text="selectedSupplier().name"></div>
                <div class="text-[12.5px] imuted" x-text="[selectedSupplier().city, selectedSupplier().state, selectedSupplier().country].filter(Boolean).join(', ') || '—'"></div>
                <div class="grid sm:grid-cols-2 gap-x-6 gap-y-1 mt-2 text-[12.5px]">
                  <div x-show="selectedSupplier().contact_person"><span class="imuted">Contact</span> <b x-text="selectedSupplier().contact_person"></b></div>
                  <div x-show="selectedSupplier().phone"><span class="imuted">Phone</span> <b x-text="selectedSupplier().phone"></b></div>
                  <div x-show="selectedSupplier().email"><span class="imuted">Email</span> <b x-text="selectedSupplier().email"></b></div>
                  <div x-show="selectedSupplier().gst_no"><span class="imuted">GSTIN</span> <b x-text="selectedSupplier().gst_no"></b></div>
                </div>
                <div class="text-[12px] mt-2 whitespace-pre-line" x-show="selectedSupplier().bank_details"><span class="imuted font-bold">Bank · </span><span x-text="selectedSupplier().bank_details"></span></div>
              </div>
              <a class="ibtn sm self-start no-print" href="{{ url('/imports/companies') }}" target="_blank">Company details ↗</a>
            </div>
          </template>

          <div class="isec">Proforma invoice</div>
          <div class="grid sm:grid-cols-2 gap-4 mb-4">
            <div><label class="ilbl">Proforma invoice no.</label><input class="iin" x-model="f.supplier_ref" placeholder="PI/2026/0142"></div>
            <div><label class="ilbl">Proforma date</label><input type="date" class="iin" x-model="f.proforma_date"></div>
          </div>
          @include('imports._files', ['list' => "docs('proforma')"])
          <div class="mt-3">@include('imports._drop', ['call' => "uploadDocs(FILES, 'proforma')", 'label' => 'Drop the supplier\'s proforma invoice here'])</div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['supplier_id', 'supplier_ref', 'proforma_date'], 'Company & proforma saved', 'machines')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 3. Machines & prices ── --}}
        <section x-show="step === 'machines'">
          <div class="ipanel-hd">
            <div><div class="k">Step 3</div><h2>Machines &amp; prices</h2><p>Each machine variety with its INR price — converted to LKR at the PO rate of <b x-text="IMP.rate(rate())"></b>.</p></div>
            <button class="ibtn no-print" x-show="can.manage" @click="addItem()"><span x-html="IMP.icon('plus')"></span> Add machine</button>
          </div>

          <template x-for="(it, i) in items" :key="it._k">
            <div class="imach">
              <div class="imach-hd">
                <span class="imach-ix" x-text="i + 1"></span>
                <div class="flex-1 min-w-0 font-bold text-[13.5px] truncate" x-text="it.name || 'New machine'"></div>
                <div class="text-right num"><div class="text-[13.5px] font-extrabold" x-text="IMP.inr(it.qty * it.unit_price_inr)"></div><div class="text-[11.5px] imuted" x-text="IMP.lkr(it.qty * it.unit_price_inr * rate())"></div></div>
                <button type="button" class="ibtn ghost sm icon danger no-print" x-show="can.manage" @click="removeItem(i)" title="Remove machine" x-html="IMP.icon('trash')"></button>
              </div>
              <div class="imach-bd grid gap-3 sm:grid-cols-6">
                <div class="sm:col-span-3"><label class="ilbl">Machine <span class="req">*</span></label><input class="iin" x-model="it.name" placeholder="e.g. Automatic Bottle Filling Machine"></div>
                <div class="sm:col-span-3"><label class="ilbl">Model / variety</label><input class="iin" x-model="it.model" placeholder="e.g. ABF-24 / 2000 BPH"></div>
                <div class="sm:col-span-1"><label class="ilbl">Qty</label><input type="number" min="1" step="1" class="iin num" x-model.number="it.qty"></div>
                <div class="sm:col-span-2"><label class="ilbl">Unit price</label><div class="iaddon"><span>₹</span><input type="number" min="0" step="0.01" class="iin num" x-model.number="it.unit_price_inr"></div>
                  <div class="iconv" x-text="'= ' + IMP.lkr(it.unit_price_inr * rate()) + ' / unit'"></div></div>
                <div class="sm:col-span-3"><label class="ilbl">Description</label><input class="iin" x-model="it.description" placeholder="Short description (optional)"></div>
              </div>
            </div>
          </template>
          <div class="iempty" x-show="!items.length" style="padding:34px">
            <div class="art" x-html="IMP.icon('cog', 'w-7 h-7')"></div><h4>No machines yet</h4><p class="text-[13px]">Add each machine variety on the supplier's proforma.</p>
            <button class="ibtn pri mt-3 no-print" x-show="can.manage" @click="addItem()"><span x-html="IMP.icon('plus')"></span> Add machine</button>
          </div>

          <div class="imoney mt-4" x-show="items.length">
            <div><div class="l">Machines</div><div class="v" x-text="items.reduce((a, it) => a + (+it.qty || 0), 0) + ' units'"></div><div class="s" x-text="items.length + ' variet' + (items.length === 1 ? 'y' : 'ies')"></div></div>
            <div><div class="l">Total (INR)</div><div class="v" x-text="IMP.inr(machinesInr())"></div><div class="s">Before packing</div></div>
            <div><div class="l">Total (LKR)</div><div class="v" style="color:var(--i-acc)" x-text="IMP.lkr(machinesInr() * rate())"></div><div class="s" x-text="'@ ' + IMP.rate(rate())"></div></div>
          </div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveItems('Machines saved', 'payments')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 4. Payments ── --}}
        <section x-show="step === 'payments'">
          <div class="ipanel-hd">
            <div><div class="k">Step 4</div><h2>Payments to supplier</h2><p>Full, advance and balance payments — how each was paid, with the bank proof.</p></div>
            <button class="ibtn pri no-print" x-show="can.manage" @click="openPayment()"><span x-html="IMP.icon('plus')"></span> Record payment</button>
          </div>

          <div class="imoney">
            <div><div class="l">Supplier total</div><div class="v" x-text="IMP.inr(summary.supplier_inr)"></div><div class="s" x-text="'Machines ' + IMP.inrShort(summary.machines_inr) + ' + packing ' + IMP.inrShort(summary.packing_inr)"></div></div>
            <div><div class="l">Paid</div><div class="v" style="color:var(--i-acc)" x-text="IMP.inr(summary.paid_inr)"></div><div class="s" x-text="order.payments.length + ' payment' + (order.payments.length === 1 ? '' : 's')"></div></div>
            <div><div class="l">Total LKR spent</div><div class="v" x-text="IMP.lkr(summary.paid_lkr + summary.shared.bank_charges)"></div>
              <div class="s" x-text="summary.paid_inr > 0 ? 'avg rate ' + IMP.rate(summary.paid_lkr / summary.paid_inr) + (summary.shared.bank_charges ? ' · incl. charges' : '') : 'Nothing paid yet'"></div></div>
            <div><div class="l" x-text="summary.balance_inr < 0 ? 'Overpaid' : 'Balance'"></div><div class="v" :style="summary.balance_inr > 0 ? 'color:#b45309' : ''" x-text="IMP.inr(Math.abs(summary.balance_inr))"></div><div class="s" x-text="'≈ ' + IMP.lkr(summary.balance_lkr) + ' at PO rate'"></div></div>
          </div>
          <div class="ibar mt-3"><div :style="'width:' + summary.paid_percent + '%'"></div></div>
          <div class="text-[11.5px] imuted mt-1 num" x-text="summary.paid_percent + '% paid' + (summary.paid_inr > 0 ? ' · average rate ' + IMP.rate(summary.paid_lkr / summary.paid_inr) : '')"></div>

          <div class="isec">Payment terms</div>
          <div class="flex flex-wrap items-center gap-3">
            <div class="iseg">
              <button type="button" :class="f.payment_terms === 'advance_balance' ? 'on' : ''" @click="f.payment_terms = 'advance_balance'">Advance + balance</button>
              <button type="button" :class="f.payment_terms === 'full' ? 'on' : ''" @click="f.payment_terms = 'full'">Full payment</button>
            </div>
            <div class="iaddon r" style="width:140px" x-show="f.payment_terms === 'advance_balance'"><input type="number" min="0" max="100" class="iin num" x-model="f.advance_percent" placeholder="Advance"><span>%</span></div>
            <span class="text-[12.5px] imuted num" x-show="f.payment_terms === 'advance_balance' && +f.advance_percent > 0"
                  x-text="'Advance ' + IMP.inr(summary.supplier_inr * f.advance_percent / 100, 0) + ' · balance ' + IMP.inr(summary.supplier_inr * (100 - f.advance_percent) / 100, 0)"></span>
            <button class="ibtn sm no-print" x-show="can.manage" @click="saveFields(['payment_terms', 'advance_percent'], 'Payment terms saved')">Save terms</button>
          </div>

          <div class="isec">Payments made</div>
          <div class="flex flex-col gap-3">
            <template x-for="p in order.payments" :key="p.id">
              <div class="imach">
                <div class="imach-hd flex-wrap">
                  <span class="ibadge" :style="kindStyle(p.kind)" x-text="kindLabel(p.kind)"></span>
                  <span class="ibadge" style="background:#0b1220;color:#fff" x-text="p.method === 'tt' ? 'TT' : 'Local transfer'"></span>
                  <span class="text-[12.5px] font-semibold" x-text="IMP.stamp(p.paid_on)"></span>
                  <div class="flex-1"></div>
                  <div class="text-right num"><div class="text-[15px] font-extrabold" x-text="IMP.inr(p.amount_inr)"></div><div class="text-[11.5px] imuted">to supplier</div></div>
                  <div class="flex gap-1 no-print">
                    <button class="ibtn ghost sm icon" x-show="can.manage" @click="openPayment(p)" title="Edit" x-html="IMP.icon('edit')"></button>
                    <button class="ibtn ghost sm icon danger" x-show="can.delete" @click="removePayment(p)" title="Delete" x-html="IMP.icon('trash')"></button>
                  </div>
                </div>
                <div class="imach-bd">
                  <div class="imoney mb-3" style="background:var(--i-acc-soft);border-color:#a7f3d0">
                    <div><div class="l">Rate applied</div><div class="v" x-text="IMP.rate(p.rate)"></div><div class="s" x-text="'1 INR in LKR' + (+p.rate !== +order.rate_inr_lkr ? ' · PO rate ' + IMP.rate(order.rate_inr_lkr) : '')"></div></div>
                    <div><div class="l">LKR spent</div><div class="v" x-text="IMP.lkr(p.amount_lkr)"></div><div class="s" x-text="'for ' + IMP.inr(p.amount_inr)"></div></div>
                    <div><div class="l">Bank charges</div><div class="v" x-text="+p.bank_charges_lkr ? IMP.lkr(p.bank_charges_lkr) : '—'"></div></div>
                    <div><div class="l">Total LKR out</div><div class="v" style="color:var(--i-acc)" x-text="IMP.lkr(+p.amount_lkr + +p.bank_charges_lkr)"></div>
                      <div class="s" x-show="+p.rate !== +order.rate_inr_lkr" x-text="(+p.rate > +order.rate_inr_lkr ? '+' : '−') + IMP.lkr(Math.abs(p.amount_inr * (p.rate - order.rate_inr_lkr)), 0) + ' vs PO rate'"></div></div>
                  </div>
                  <div class="grid sm:grid-cols-3 gap-3 text-[12.5px]">
                    <div><div class="imuted text-[11px] font-bold uppercase tracking-wider">Bank</div><div class="font-semibold mt-0.5" x-text="p.bank_name || '—'"></div></div>
                    <div><div class="imuted text-[11px] font-bold uppercase tracking-wider">From account</div><div class="font-semibold mt-0.5" x-text="p.from_account || '—'"></div></div>
                    <div><div class="imuted text-[11px] font-bold uppercase tracking-wider">Reference</div><div class="font-semibold mt-0.5 num" x-text="p.reference_no || '—'"></div></div>
                  </div>
                  <div class="text-[12.5px] mt-3 whitespace-pre-line" x-show="p.description" x-text="p.description"></div>
                  <div class="mt-3">
                    <div class="text-[11px] font-bold uppercase tracking-wider imuted mb-2">Payment proof</div>
                    @include('imports._files', ['list' => "docs('payment_proof', { payment_id: p.id })"])
                    <div class="mt-2" x-show="can.manage && !docs('payment_proof', { payment_id: p.id }).length">
                      @include('imports._drop', ['call' => "uploadDocs(FILES, 'payment_proof', { payment_id: p.id })", 'label' => 'Upload the TT advice / transfer slip'])
                    </div>
                    <label class="ibtn sm mt-2 no-print cursor-pointer" x-show="can.manage && docs('payment_proof', { payment_id: p.id }).length">
                      <input type="file" class="hidden" multiple @change="uploadDocs($event.target.files, 'payment_proof', { payment_id: p.id }); $event.target.value = ''">
                      <span x-html="IMP.icon('upload')"></span> Add another proof
                    </label>
                  </div>
                </div>
              </div>
            </template>
            <div class="iempty" style="padding:30px" x-show="!order.payments.length">
              <div class="art" x-html="IMP.icon('cash', 'w-7 h-7')"></div><h4>No payments yet</h4>
              <p class="text-[13px]" x-text="f.payment_terms === 'full' ? 'Record the full payment once it is sent.' : 'Record the advance once it is sent, then the balance before dispatch.'"></p>
            </div>
          </div>
        </section>

        {{-- ── 5. Specifications ── --}}
        <section x-show="step === 'specs'">
          <div class="ipanel-hd"><div><div class="k">Step 5</div><h2>Machine specifications</h2><p>The technical specification we ask the supplier for — per machine, so it can be checked on arrival.</p></div></div>
          <template x-for="(it, i) in items" :key="it._k">
            <div class="imach">
              <div class="imach-hd">
                <span class="imach-ix" x-text="i + 1"></span>
                <div class="flex-1 min-w-0"><div class="font-bold text-[13.5px] truncate" x-text="it.name || 'Machine ' + (i + 1)"></div><div class="text-[11.5px] imuted" x-text="(it.model || '') + (it.qty > 1 ? ' · ' + it.qty + ' units' : '')"></div></div>
                <span class="ibadge" :style="SpecLib.filled(it.specifications) ? 'background:#ecfdf5;color:#047857' : 'background:var(--i-soft);color:var(--i-ink3)'" x-text="SpecLib.filled(it.specifications) + ' spec' + (SpecLib.filled(it.specifications) === 1 ? '' : 's')"></span>
              </div>
              <div class="imach-bd">
                @include('imports._spec-editor')
                <label class="ilbl mt-5">Other requirements</label>
                <textarea class="iin" rows="2" x-model="it.spec_notes" placeholder="Finish, colour, voltage plug type, spare parts, manuals, testing before dispatch…"></textarea>
              </div>
            </div>
          </template>
          <div class="iempty" x-show="!items.length" style="padding:30px"><h4>Add machines first</h4><p class="text-[13px]">Specifications are recorded per machine — add them in step 3.</p></div>
          <div class="isec">General notes to supplier</div>
          <textarea class="iin" rows="3" x-model="f.spec_notes" placeholder="Requirements that apply to the whole order…"></textarea>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveItems('Specifications saved', 'packing', ['spec_notes'])"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 6. Wooden packing ── --}}
        <section x-show="step === 'packing'">
          <div class="ipanel-hd"><div><div class="k">Step 6</div><h2>Wooden packing</h2><p>Packing charge, weight before and after packing, crate size and CBM — with photos of each crate.</p></div></div>
          <div class="grid sm:grid-cols-[220px_1fr] gap-4 mb-4">
            <div><label class="ilbl">Packing completed on</label><input type="date" class="iin" x-model="f.packed_on"></div>
            <div><label class="ilbl">Packing notes</label><input class="iin" x-model="f.packing_notes" placeholder="Crate type, fumigation certificate, marks & numbers…"></div>
          </div>

          <template x-for="(it, i) in items" :key="it._k">
            <div class="imach">
              <div class="imach-hd">
                <span class="imach-ix" x-text="i + 1"></span>
                <div class="flex-1 min-w-0"><div class="font-bold text-[13.5px] truncate" x-text="it.name || 'Machine ' + (i + 1)"></div><div class="text-[11.5px] imuted" x-text="it.qty + ' unit' + (it.qty > 1 ? 's' : '') + ' · weights & size per unit'"></div></div>
                <div class="text-right num text-[12px]"><div class="font-extrabold text-[13px]" x-text="IMP.num((+it.gross_weight_kg || 0) * it.qty) + ' kg'"></div><div class="imuted" x-text="IMP.num((+it.cbm || 0) * it.qty, 3) + ' CBM'"></div></div>
              </div>
              <div class="imach-bd">
                <div class="grid gap-3 sm:grid-cols-3">
                  <div><label class="ilbl">Packing charge (line)</label><div class="iaddon"><span>₹</span><input type="number" min="0" step="0.01" class="iin num" x-model.number="it.packing_charge_inr"></div><div class="iconv" x-text="'= ' + IMP.lkr((+it.packing_charge_inr || 0) * rate())"></div></div>
                  <div><label class="ilbl">Weight before packing</label><div class="iaddon r"><input type="number" min="0" step="0.01" class="iin num" x-model.number="it.net_weight_kg"><span>kg</span></div></div>
                  <div><label class="ilbl">Weight after packing</label><div class="iaddon r"><input type="number" min="0" step="0.01" class="iin num" x-model.number="it.gross_weight_kg"><span>kg</span></div>
                    <div class="ihint" x-show="+it.gross_weight_kg > 0 && +it.net_weight_kg > 0" x-text="'Crate adds ' + IMP.num(it.gross_weight_kg - it.net_weight_kg) + ' kg'"></div></div>
                </div>
                <div class="grid gap-3 grid-cols-2 sm:grid-cols-4 mt-3">
                  <div><label class="ilbl">Length</label><div class="iaddon r"><input type="number" min="0" step="0.1" class="iin num" x-model.number="it.length_cm" @input="autoCbm(it)"><span>cm</span></div></div>
                  <div><label class="ilbl">Width</label><div class="iaddon r"><input type="number" min="0" step="0.1" class="iin num" x-model.number="it.width_cm" @input="autoCbm(it)"><span>cm</span></div></div>
                  <div><label class="ilbl">Height</label><div class="iaddon r"><input type="number" min="0" step="0.1" class="iin num" x-model.number="it.height_cm" @input="autoCbm(it)"><span>cm</span></div></div>
                  <div><label class="ilbl">CBM / unit</label><div class="iaddon r"><input type="number" min="0" step="0.0001" class="iin num" x-model.number="it.cbm"><span>m³</span></div><div class="ihint">Auto from L × W × H</div></div>
                </div>
                <div class="mt-4" x-show="it.id">
                  <div class="text-[11px] font-bold uppercase tracking-wider imuted mb-2">Packing images</div>
                  <div class="igallery mb-2" x-show="docs('packing_image', { item_id: it.id }).length">
                    <template x-for="d in docs('packing_image', { item_id: it.id })" :key="d.id">
                      <a :href="d.url" target="_blank" rel="noopener" :title="d.file_name">
                        <template x-if="d.is_image"><img :src="d.url" alt=""></template>
                        <template x-if="!d.is_image"><span class="flex w-full h-full items-center justify-center text-[11px] font-extrabold imuted" x-text="IMP.ext(d.file_name)"></span></template>
                        <button type="button" x-show="can.delete" @click.prevent="removeDoc(d)" x-html="IMP.icon('x', 'w-3.5 h-3.5')"></button>
                      </a>
                    </template>
                  </div>
                  @include('imports._drop', ['call' => "uploadDocs(FILES, 'packing_image', { item_id: it.id })", 'label' => 'Drop crate photos here', 'hint' => 'JPG, PNG, WEBP · up to 20 MB each', 'icon' => 'image', 'accept' => 'image/*'])
                </div>
                <div class="ihint mt-3" x-show="!it.id">Save this machine first to add packing images.</div>
              </div>
            </div>
          </template>
          <div class="iempty" x-show="!items.length" style="padding:30px"><h4>Add machines first</h4><p class="text-[13px]">Packing is recorded per machine — add them in step 3.</p></div>

          <div class="imoney mt-4" x-show="items.length">
            <div><div class="l">Before packing</div><div class="v" x-text="IMP.num(itemsSum('net_weight_kg')) + ' kg'"></div></div>
            <div><div class="l">After packing</div><div class="v" x-text="IMP.num(itemsSum('gross_weight_kg')) + ' kg'"></div></div>
            <div><div class="l">Total CBM</div><div class="v" x-text="IMP.num(itemsSum('cbm'), 3) + ' m³'"></div></div>
            <div><div class="l">Packing charges</div><div class="v" x-text="IMP.inr(packingInr())"></div><div class="s" x-text="IMP.lkr(packingInr() * rate())"></div></div>
          </div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveItems('Packing saved', 'transport', ['packed_on', 'packing_notes'])"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 7. Transport ── --}}
        <section x-show="step === 'transport'">
          <div class="ipanel-hd"><div><div class="k">Step 7</div><h2>Transport in India</h2><p>From the supplier to the port — the carrier, tracking number, weight and what it cost.</p></div></div>
          <label class="ilbl">Route</label>
          <div class="ichoice">
            <button type="button" :class="f.transport_route === 'ahmedabad_chennai' ? 'on' : ''" @click="pickRoute('ahmedabad_chennai')"><span class="ic" x-html="IMP.icon('truck')"></span><span><b>Ahmedabad → Chennai</b><small>Road transport to Chennai</small></span></button>
            <button type="button" :class="f.transport_route === 'mundra_port' ? 'on' : ''" @click="pickRoute('mundra_port')"><span class="ic" x-html="IMP.icon('anchor')"></span><span><b>Mundra Port</b><small>To Mundra, Gujarat</small></span></button>
            <button type="button" :class="f.transport_route === 'other' ? 'on' : ''" @click="pickRoute('other')"><span class="ic" x-html="IMP.icon('pin')"></span><span><b>Other route</b><small>Enter from / to</small></span></button>
          </div>
          <div class="grid sm:grid-cols-2 gap-4 mt-4">
            <div><label class="ilbl">From</label><input class="iin" x-model="f.transport_from" placeholder="Ahmedabad"></div>
            <div><label class="ilbl">To</label><input class="iin" x-model="f.transport_to" placeholder="Chennai"></div>
          </div>

          <div class="isec">Carrier &amp; tracking</div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="ilbl">Transporter / travels</label><input class="iin" x-model="f.transporter_name" placeholder="e.g. Safexpress"></div>
            <div><label class="ilbl">Mode</label>
              <select class="iin" x-model="f.transport_mode">
                <option value="">Select…</option>
                <template x-for="m in ['Road — lorry / truck', 'Road — parcel service', 'Courier', 'Rail', 'Sea — coastal', 'Air', 'Other']" :key="m"><option :value="m" x-text="m" :selected="f.transport_mode === m"></option></template>
              </select></div>
            <div><label class="ilbl">Tracking / waybill no.</label><input class="iin num" x-model="f.tracking_no" placeholder="100044733604"></div>
            <div><label class="ilbl">Tracking URL</label>
              <div class="flex gap-2"><input class="iin" x-model="f.tracking_url" placeholder="https://www.safexpress.com/…"><a class="ibtn icon flex-shrink-0" x-show="f.tracking_url" :href="f.tracking_url" target="_blank" rel="noopener" x-html="IMP.icon('link')"></a></div></div>
            <div><label class="ilbl">Carrier contact</label><input class="iin" x-model="f.transport_contact" placeholder="Name / phone"></div>
            <div><label class="ilbl">Dispatched on</label><input type="date" class="iin" x-model="f.dispatched_on"></div>
            <div><label class="ilbl">Charged weight</label><div class="iaddon r"><input type="number" min="0" step="0.01" class="iin num" x-model="f.transport_weight_kg"><span>kg</span></div>
              <button type="button" class="ihint underline no-print" x-show="!f.transport_weight_kg && summary.gross_weight_kg > 0" @click="f.transport_weight_kg = summary.gross_weight_kg" x-text="'Use packed weight ' + IMP.num(summary.gross_weight_kg) + ' kg'"></button></div>
          </div>

          <div class="isec">Payment</div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="ilbl">Amount</label><div class="iaddon"><span>₹</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.transport_amount_inr"></div></div>
            <div><label class="ilbl">Paid on</label><input type="date" class="iin" x-model="f.transport_paid_on" @change="autoRate('transport_rate', f.transport_paid_on)"></div>
            <div><label class="ilbl">Payment reference</label><input class="iin" x-model="f.transport_payment_ref" placeholder="UPI / bank ref"></div>
            <div><label class="ilbl">Rate on that day — 1 INR</label><div class="iaddon r"><input type="number" min="0" step="0.0001" class="iin num" x-model="f.transport_rate" :placeholder="IMP.rate(rate())"><span>LKR</span></div>
              <div class="ihint flex flex-wrap gap-x-2"><span x-text="rateNote(f.transport_paid_on, 'paid date')"></span>
                <button type="button" class="font-bold underline" style="color:var(--i-acc)" x-show="dayRate(f.transport_paid_on) && +f.transport_rate !== dayRate(f.transport_paid_on)" @click="f.transport_rate = dayRate(f.transport_paid_on)" x-text="'Use ' + IMP.rate(dayRate(f.transport_paid_on))"></button></div></div>
            <div><label class="ilbl">In LKR</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" :value="chargeLkr('transport_rate', 'transport_amount_inr') || ''" @change="setChargeLkr('transport_rate', 'transport_amount_inr', $event.target.value)" placeholder="0.00"></div>
              <div class="ihint" x-text="+f.transport_rate > 0 ? 'At ' + IMP.rate(f.transport_rate) + ' — type the LKR you paid to work out the rate' : 'At the PO rate ' + IMP.rate(rate()) + ' until the day\'s rate is set'"></div></div>
            <div class="sm:col-span-3" x-show="+f.transport_amount_inr > 0 && +f.transport_weight_kg > 0"><span class="ibadge" style="background:var(--i-acc-soft);color:var(--i-acc)" x-text="IMP.inr(f.transport_amount_inr / f.transport_weight_kg) + ' per kg'"></span></div>
          </div>
          <label class="ilbl mt-4">Notes</label>
          <textarea class="iin" rows="2" x-model="f.transport_notes"></textarea>
          <div class="isec">Receipts &amp; LR copy</div>
          @include('imports._files', ['list' => "docs('transport')"])
          <div class="mt-3">@include('imports._drop', ['call' => "uploadDocs(FILES, 'transport')", 'label' => 'Drop the LR / waybill / receipt'])</div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['transport_route', 'transport_from', 'transport_to', 'transporter_name', 'transport_mode', 'transport_contact', 'tracking_no', 'tracking_url', 'transport_weight_kg', 'dispatched_on', 'transport_amount_inr', 'transport_rate', 'transport_paid_on', 'transport_payment_ref', 'transport_notes'], 'Transport saved', 'port')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 8. Port ── --}}
        <section x-show="step === 'port'">
          <div class="ipanel-hd"><div><div class="k">Step 8</div><h2>Port in India</h2><p>Arrival and collection at the port, and the charge paid there.</p></div></div>
          <label class="ilbl">Port</label>
          <div class="ichoice">
            <template x-for="p in ports" :key="p.key">
              <button type="button" :class="portKey() === p.key ? 'on' : ''" @click="pickPort(p.key)"><span class="ic" x-html="IMP.icon('anchor')"></span><span><b x-text="p.label"></b><small x-text="p.sub"></small></span></button>
            </template>
          </div>
          <div class="mt-3" x-show="portKey() === 'other'"><label class="ilbl">Port name</label><input class="iin" x-model="f.port_name" placeholder="e.g. Tuticorin Port"></div>
          <div class="grid sm:grid-cols-3 gap-4 mt-4">
            <div><label class="ilbl">Arrived at port</label><input type="date" class="iin" x-model="f.port_arrived_on" @change="f.port_collected_on || autoRate('port_rate', portDate())"></div>
            <div><label class="ilbl">Collected date</label><input type="date" class="iin" x-model="f.port_collected_on" @change="autoRate('port_rate', portDate())"></div>
            <div><label class="ilbl">Agent / forwarder</label><input class="iin" x-model="f.port_agent"></div>
          </div>
          <div class="isec">Port charges</div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="ilbl">Given price (INR)</label><div class="iaddon"><span>₹</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.port_charge_inr"></div></div>
            <div><label class="ilbl">Rate on that day — 1 INR</label><div class="iaddon r"><input type="number" min="0" step="0.0001" class="iin num" x-model="f.port_rate" :placeholder="IMP.rate(rate())"><span>LKR</span></div>
              <div class="ihint flex flex-wrap gap-x-2"><span x-text="rateNote(portDate(), 'collected date')"></span>
                <button type="button" class="font-bold underline" style="color:var(--i-acc)" x-show="dayRate(portDate()) && +f.port_rate !== dayRate(portDate())" @click="f.port_rate = dayRate(portDate())" x-text="'Use ' + IMP.rate(dayRate(portDate()))"></button></div></div>
            <div><label class="ilbl">In LKR</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" :value="chargeLkr('port_rate', 'port_charge_inr') || ''" @change="setChargeLkr('port_rate', 'port_charge_inr', $event.target.value)" placeholder="0.00"></div>
              <div class="ihint" x-text="+f.port_rate > 0 ? 'At ' + IMP.rate(f.port_rate) + ' — type the LKR you paid to work out the rate' : 'At the PO rate ' + IMP.rate(rate()) + ' until the day\'s rate is set'"></div></div>
          </div>
          <label class="ilbl mt-4">Notes</label>
          <textarea class="iin" rows="2" x-model="f.port_notes"></textarea>
          <div class="isec">Port receipts</div>
          @include('imports._files', ['list' => "docs('port')"])
          <div class="mt-3">@include('imports._drop', ['call' => "uploadDocs(FILES, 'port')", 'label' => 'Drop port receipts here'])</div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['port_name', 'port_agent', 'port_arrived_on', 'port_collected_on', 'port_charge_inr', 'port_rate', 'port_notes'], 'Port details saved', 'cargo')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 9. Cargo & clearance ── --}}
        <section x-show="step === 'cargo'">
          <div class="ipanel-hd"><div><div class="k">Step 9</div><h2>Cargo &amp; clearance</h2><p>Shipping to Sri Lanka and customs clearance — per-kg freight, clearance charge and the cargo bill (LKR).</p></div></div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="ilbl">Cargo agent</label><input class="iin" x-model="f.cargo_agent" placeholder="Forwarder / clearing agent"></div>
            <div><label class="ilbl">Mode</label>
              <div class="iseg w-full"><button type="button" class="flex-1" :class="f.cargo_mode === 'sea' ? 'on' : ''" @click="f.cargo_mode = 'sea'">Sea</button><button type="button" class="flex-1" :class="f.cargo_mode === 'air' ? 'on' : ''" @click="f.cargo_mode = 'air'">Air</button></div></div>
            <div><label class="ilbl">B/L or AWB no.</label><input class="iin num" x-model="f.cargo_ref"></div>
            <div><label class="ilbl">Shipped on</label><input type="date" class="iin" x-model="f.cargo_shipped_on"></div>
            <div><label class="ilbl">Arrived in Colombo</label><input type="date" class="iin" x-model="f.cargo_arrived_on"></div>
            <div><label class="ilbl">Cleared on</label><input type="date" class="iin" x-model="f.cargo_cleared_on"></div>
          </div>
          <div class="isec">Cargo payment (LKR)</div>
          <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
            <div><label class="ilbl">Chargeable weight</label><div class="iaddon r"><input type="number" min="0" step="0.01" class="iin num" x-model="f.cargo_weight_kg"><span>kg</span></div>
              <button type="button" class="ihint underline no-print" x-show="!f.cargo_weight_kg && summary.gross_weight_kg > 0" @click="f.cargo_weight_kg = summary.gross_weight_kg" x-text="'Use ' + IMP.num(summary.gross_weight_kg) + ' kg'"></button></div>
            <div><label class="ilbl">Per kg price</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.cargo_rate_per_kg"></div></div>
            <div><label class="ilbl">Clearance charge</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.cargo_clearance_charge"></div></div>
            <div><label class="ilbl">Other charges</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.cargo_other_charges"></div><div class="ihint">Duty, handling, DO…</div></div>
          </div>
          <div class="imoney mt-4">
            <div><div class="l">Freight</div><div class="v" x-text="IMP.lkr(cargoFreight())"></div><div class="s" x-text="IMP.num(f.cargo_weight_kg || 0) + ' kg × ' + IMP.lkr(f.cargo_rate_per_kg || 0)"></div></div>
            <div><div class="l">Clearance</div><div class="v" x-text="IMP.lkr(+f.cargo_clearance_charge || 0)"></div></div>
            <div><div class="l">Other</div><div class="v" x-text="IMP.lkr(+f.cargo_other_charges || 0)"></div></div>
            <div><div class="l">Cargo total</div><div class="v" style="color:var(--i-acc)" x-text="IMP.lkr(cargoFreight() + (+f.cargo_clearance_charge || 0) + (+f.cargo_other_charges || 0))"></div></div>
          </div>
          <label class="ilbl mt-4">Notes</label>
          <textarea class="iin" rows="2" x-model="f.cargo_notes"></textarea>
          <div class="isec">Cargo bill</div>
          @include('imports._files', ['list' => "docs('cargo_bill')"])
          <div class="mt-3">@include('imports._drop', ['call' => "uploadDocs(FILES, 'cargo_bill')", 'label' => 'Drop the cargo / clearance bill here'])</div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['cargo_agent', 'cargo_mode', 'cargo_ref', 'cargo_shipped_on', 'cargo_arrived_on', 'cargo_cleared_on', 'cargo_weight_kg', 'cargo_rate_per_kg', 'cargo_clearance_charge', 'cargo_other_charges', 'cargo_notes'], 'Cargo details saved', 'delivery')"><span x-html="IMP.icon('check')"></span> Save &amp; continue</button></div>
        </section>

        {{-- ── 10. Forklift & delivery ── --}}
        <section x-show="step === 'delivery'">
          <div class="ipanel-hd"><div><div class="k">Step 10</div><h2>Forklift &amp; transport in Sri Lanka</h2><p>Unloading and getting the machines to their destination (LKR).</p></div></div>
          <div class="isec">Forklift</div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="ilbl">Forklift payment</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.forklift_charge"></div></div>
            <div><label class="ilbl">Paid on</label><input type="date" class="iin" x-model="f.forklift_paid_on"></div>
            <div><label class="ilbl">Details</label><input class="iin" x-model="f.forklift_details" placeholder="Operator, hours, location"></div>
          </div>
          <div class="isec">Transport</div>
          <div class="grid sm:grid-cols-3 gap-4">
            <div><label class="ilbl">Transport payment</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="f.local_transport_charge"></div></div>
            <div><label class="ilbl">Paid on</label><input type="date" class="iin" x-model="f.local_transport_paid_on"></div>
            <div><label class="ilbl">Details</label><input class="iin" x-model="f.local_transport_details" placeholder="Vehicle no., driver, from → to"></div>
          </div>
          <div class="isec">Delivery</div>
          <div class="grid sm:grid-cols-2 gap-4">
            <div><label class="ilbl">Delivered on</label><input type="date" class="iin" x-model="f.delivered_on"></div>
            <div><label class="ilbl">Delivered to</label><input class="iin" x-model="f.delivered_to" placeholder="Warehouse / customer site"></div>
            <div class="sm:col-span-2"><label class="ilbl">Notes</label><textarea class="iin" rows="2" x-model="f.delivery_notes"></textarea></div>
          </div>
          <div class="isec">Receipts</div>
          @include('imports._files', ['list' => "docs('delivery')"])
          <div class="mt-3">@include('imports._drop', ['call' => "uploadDocs(FILES, 'delivery')", 'label' => 'Drop forklift / transport receipts here'])</div>
          <div class="ipanel-ft no-print" x-show="can.manage"><button class="ibtn pri" @click="saveFields(['forklift_charge', 'forklift_paid_on', 'forklift_details', 'local_transport_charge', 'local_transport_paid_on', 'local_transport_details', 'delivered_on', 'delivered_to', 'delivery_notes'], 'Delivery saved', 'summary')"><span x-html="IMP.icon('check')"></span> Save &amp; view summary</button></div>
        </section>

        {{-- ── Summary ── --}}
        <section x-show="step === 'summary'">
          <div class="ipanel-hd">
            <div><div class="k" style="color:var(--i-gold)">Final</div><h2>Summary of each machine</h2><p>Landed cost per machine in LKR — supplier price at the rates actually paid, plus its share of every shipping and clearing cost.</p></div>
            <div class="flex items-center gap-2 no-print">
              <span class="text-[11.5px] font-bold imuted uppercase tracking-wider">Split shared costs by</span>
              <div class="iseg">
                <template x-for="b in [['weight', 'Weight'], ['cbm', 'CBM'], ['value', 'Value']]" :key="b[0]">
                  <button type="button" :class="order.allocation_basis === b[0] ? 'on' : ''" @click="setBasis(b[0])" x-text="b[1]"></button>
                </template>
              </div>
            </div>
          </div>
          <div class="iwarn mb-4" x-show="summary.basis_used !== summary.basis" x-text="'No ' + (summary.basis === 'weight' ? 'packed weights' : 'CBM') + ' recorded yet, so shared costs are split by ' + (summary.basis_used === 'value' ? 'machine value' : 'quantity') + ' for now.'"></div>

          {{-- Composition --}}
          <div class="rounded-[18px] p-5 mb-5" style="background:linear-gradient(135deg,#fffbeb,#fff 60%);border:1px solid #fde68a">
            <div class="flex flex-wrap items-end justify-between gap-3">
              <div><div class="text-[11px] font-extrabold tracking-[.14em] uppercase" style="color:var(--i-gold)">Total landed cost</div>
                <div class="text-[30px] font-extrabold tracking-tight num" style="color:#0b1220" x-text="IMP.lkr(summary.landed_lkr)"></div>
                <div class="text-[12.5px] num" style="color:#78716c" x-text="summary.units + ' units · goods ' + IMP.lkr(summary.goods_lkr, 0) + ' + shipping & clearing ' + IMP.lkr(summary.shared_total, 0)"></div></div>
              <div class="text-right text-[12px] num" style="color:#78716c">
                <div>PO rate <b style="color:#0b1220" x-text="IMP.rate(summary.rate)"></b></div>
                <div>Effective supplier rate <b style="color:#0b1220" x-text="IMP.rate(summary.effective_rate)"></b></div>
              </div>
            </div>
            <div class="flex h-3 rounded-full overflow-hidden mt-4" style="background:#f5f5f4">
              <template x-for="c in composition()" :key="c.key"><div :style="'width:' + c.pct + '%;background:' + c.color" :title="c.label + ' · ' + IMP.lkr(c.value, 0)"></div></template>
            </div>
            <div class="flex flex-wrap gap-x-4 gap-y-1.5 mt-3">
              <template x-for="c in composition()" :key="c.key">
                <div class="flex items-center gap-1.5 text-[11.5px]" style="color:#57534e"><span class="w-2.5 h-2.5 rounded-sm" :style="'background:' + c.color"></span><span x-text="c.label"></span><b class="num" style="color:#1c1917" x-text="IMP.lkrShort(c.value)"></b></div>
              </template>
            </div>
          </div>

          {{-- Per-machine table --}}
          <div class="overflow-x-auto rounded-[14px]" style="border:1px solid var(--i-line)">
            <table class="itable isum">
              <thead><tr>
                <th>Machine</th><th class="text-right">Qty</th><th class="text-right">Price (INR)</th><th class="text-right">Landed (LKR)</th><th class="text-right">Per unit</th><th class="text-right">Machine</th><th class="text-right">Packing</th>
                <th class="text-right">India transport + port</th><th class="text-right">Cargo + clearance</th><th class="text-right">Forklift + local</th>
              </tr></thead>
              <tbody>
                <template x-for="l in summary.lines" :key="l.item_id">
                  <tr>
                    <td><div class="font-bold" x-text="l.name"></div><div class="text-[11.5px] imuted" x-text="(l.model || '') + ' · ' + l.share_percent + '% share'"></div></td>
                    <td class="text-right num" x-text="l.qty"></td>
                    <td class="text-right num" x-text="IMP.inr(l.line_inr, 0)"></td>
                    <td class="text-right num font-extrabold" x-text="IMP.lkr(l.landed_lkr, 0)"></td>
                    <td class="text-right num font-extrabold" style="color:var(--i-gold)" x-text="IMP.lkr(l.landed_unit_lkr, 0)"></td>
                    <td class="text-right num" x-text="IMP.num(l.costs.machine, 0)"></td>
                    <td class="text-right num" x-text="IMP.num(l.costs.packing, 0)"></td>
                    <td class="text-right num" x-text="IMP.num(l.costs.transport + l.costs.port, 0)"></td>
                    <td class="text-right num" x-text="IMP.num(l.costs.freight + l.costs.clearance + l.costs.cargo_other, 0)"></td>
                    <td class="text-right num" x-text="IMP.num(l.costs.forklift + l.costs.local_transport + l.costs.bank_charges, 0)"></td>
                  </tr>
                </template>
              </tbody>
              <tfoot x-show="summary.lines.length"><tr>
                <td>Total</td><td class="text-right num" x-text="summary.units"></td><td class="text-right num" x-text="IMP.inr(summary.machines_inr, 0)"></td><td class="text-right num" x-text="IMP.lkr(summary.landed_lkr, 0)"></td><td></td>
                <td class="text-right num" x-text="IMP.num(sumCost('machine'), 0)"></td><td class="text-right num" x-text="IMP.num(sumCost('packing'), 0)"></td>
                <td class="text-right num" x-text="IMP.num(summary.shared.transport + summary.shared.port, 0)"></td>
                <td class="text-right num" x-text="IMP.num(summary.shared.freight + summary.shared.clearance + summary.shared.cargo_other, 0)"></td>
                <td class="text-right num" x-text="IMP.num(summary.shared.forklift + summary.shared.local_transport + summary.shared.bank_charges, 0)"></td>
              </tr></tfoot>
            </table>
            <div class="iempty" style="padding:28px" x-show="!summary.lines.length"><h4>No machines yet</h4><p class="text-[13px]">Add machines in step 3 to see their landed cost.</p></div>
          </div>
          <div class="ihint mt-2" x-show="summary.shared.bank_charges > 0">Bank charges on supplier payments are included under Forklift + local.</div>

          {{-- Per-machine cards --}}
          <div class="grid gap-4 mt-5 xl:grid-cols-2">
            <template x-for="(l, i) in summary.lines" :key="l.item_id">
              <div class="imach" style="margin-top:0">
                <div class="imach-hd">
                  <span class="imach-ix" x-text="i + 1"></span>
                  <div class="flex-1 min-w-0"><div class="font-extrabold text-[14px] truncate" x-text="l.name"></div><div class="text-[11.5px] imuted" x-text="[l.model, l.qty + ' unit' + (l.qty > 1 ? 's' : '')].filter(Boolean).join(' · ')"></div></div>
                  <div class="text-right"><div class="text-[10.5px] font-bold uppercase tracking-wider imuted">Landed / unit</div><div class="text-[17px] font-extrabold num" style="color:var(--i-gold)" x-text="IMP.lkr(l.landed_unit_lkr, 0)"></div></div>
                </div>
                <div class="imach-bd">
                  <div class="grid grid-cols-3 gap-2 text-center mb-3">
                    <div class="rounded-[10px] py-2" style="background:var(--i-soft)"><div class="text-[10.5px] font-bold uppercase imuted">Unit price</div><div class="text-[13px] font-extrabold num" x-text="IMP.inr(l.unit_price_inr, 0)"></div></div>
                    <div class="rounded-[10px] py-2" style="background:var(--i-soft)"><div class="text-[10.5px] font-bold uppercase imuted">Packed weight</div><div class="text-[13px] font-extrabold num" x-text="l.gross_weight_kg !== null ? IMP.num(l.gross_weight_kg) + ' kg' : '—'"></div></div>
                    <div class="rounded-[10px] py-2" style="background:var(--i-soft)"><div class="text-[10.5px] font-bold uppercase imuted">Volume</div><div class="text-[13px] font-extrabold num" x-text="l.cbm !== null ? IMP.num(l.cbm, 3) + ' m³' : '—'"></div></div>
                  </div>
                  <template x-for="c in lineRows(l)" :key="c.label">
                    <div class="flex items-center gap-3 py-1.5 text-[12.5px]" style="border-bottom:1px dashed var(--i-line)">
                      <span class="w-2 h-2 rounded-sm flex-shrink-0" :style="'background:' + c.color"></span>
                      <span class="flex-1" x-text="c.label"></span>
                      <span class="w-24 h-1.5 rounded-full overflow-hidden" style="background:var(--i-soft)"><span class="block h-full" :style="'width:' + (l.landed_lkr > 0 ? c.value / l.landed_lkr * 100 : 0) + '%;background:' + c.color"></span></span>
                      <span class="w-28 text-right num font-semibold" x-text="IMP.lkr(c.value, 0)"></span>
                    </div>
                  </template>
                  <div class="flex justify-between pt-2.5 text-[13px] font-extrabold"><span>Landed cost (line)</span><span class="num" x-text="IMP.lkr(l.landed_lkr)"></span></div>
                  <template x-if="itemById(l.item_id)?.specifications?.length">
                    <div class="mt-3 rounded-[10px] p-3" style="background:var(--i-soft)">
                      <div class="text-[10.5px] font-bold uppercase tracking-wider imuted mb-1.5">Specification</div>
                      <div class="grid grid-cols-2 gap-x-4 gap-y-1 text-[12px]">
                        <template x-for="s in itemById(l.item_id).specifications" :key="s.label + s.value"><div><span class="imuted" x-text="s.label + ': '"></span><b x-text="s.value || '—'"></b></div></template>
                      </div>
                    </div>
                  </template>
                </div>
              </div>
            </template>
          </div>
        </section>

        </fieldset>
      </div>
    </div>
  </div>
  </template>

  {{-- ═══ Payment modal ═══ --}}
  <template x-if="pay.open">
    <div>
      <div class="ibackdrop" @click="pay.open = false"></div>
      <div class="imodal-wrap" @keydown.escape.window="pay.open = false">
        <div class="imodal lg" @click.stop>
          <div class="imodal-hd">
            <div><h3 x-text="pay.id ? 'Edit payment' : 'Record payment'"></h3><p x-text="'To ' + (order.supplier?.name ?? 'supplier') + ' · balance ' + IMP.inr(Math.max(0, summary.balance_inr), 0)"></p></div>
            <button class="ix" @click="pay.open = false" x-html="IMP.icon('x', 'w-5 h-5')"></button>
          </div>
          <div class="imodal-bd">
            <label class="ilbl">Payment</label>
            <div class="iseg mb-4">
              <template x-for="k in ['advance', 'balance', 'full']" :key="k"><button type="button" :class="pay.f.kind === k ? 'on' : ''" @click="pay.f.kind = k; suggestAmount()" x-text="kindLabel(k)"></button></template>
            </div>
            <div class="grid sm:grid-cols-2 gap-4">
              <div><label class="ilbl">Paid on <span class="req">*</span></label><input type="date" class="iin" x-model="pay.f.paid_on" @change="payDateRate()"></div>
              <div><label class="ilbl">Rate applied — 1 INR in LKR <span class="req">*</span></label><div class="iaddon r"><input type="number" min="0" step="0.0001" class="iin num" x-model="pay.f.rate" @input="payRate()"><span>LKR</span></div>
                <div class="ihint flex flex-wrap gap-x-2">
                  <span x-text="rateNote(pay.f.paid_on, 'payment date') + ' — or the rate your bank gave you.'"></span>
                  <button type="button" class="font-bold underline" style="color:var(--i-acc)" x-show="dayRate(pay.f.paid_on) && +pay.f.rate !== dayRate(pay.f.paid_on)" @click="pay.f.rate = dayRate(pay.f.paid_on); payRate()" x-text="'Use ' + IMP.rate(dayRate(pay.f.paid_on))"></button>
                  <button type="button" class="font-bold underline" style="color:var(--i-acc)" x-show="+pay.f.amount_inr > 0 && +pay.f.amount_lkr > 0" @click="deriveRate()">Work out rate from both amounts</button>
                </div></div>
            </div>

            <div class="grid sm:grid-cols-[1fr_auto_1fr] gap-3 items-start mt-4 rounded-[14px] p-4" style="background:var(--i-soft);border:1px solid var(--i-line)">
              <div><label class="ilbl">Amount in LKR <span class="req">*</span></label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="pay.f.amount_lkr" @input="payLkr()" placeholder="0.00"></div>
                <div class="ihint">LKR spent from our account</div></div>
              <div class="hidden sm:flex items-center justify-center pt-7" style="color:var(--i-ink3)" title="Linked at the rate"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M7 16l-4-4m0 0l4-4m-4 4h18M17 8l4 4m0 0l-4 4"/></svg></div>
              <div><label class="ilbl">Amount in INR <span class="req">*</span></label><div class="iaddon"><span>₹</span><input type="number" min="0" step="0.01" class="iin num" x-model="pay.f.amount_inr" @input="payInr()" placeholder="0.00"></div>
                <div class="ihint">Received by the supplier</div></div>
              <div class="sm:col-span-3 text-[11.5px] imuted">Type either amount — the other fills in at the rate. Changing the rate keeps the amount you typed last (<b x-text="pay.src === 'lkr' ? 'LKR' : 'INR'"></b>).</div>
            </div>

            <div class="grid sm:grid-cols-2 gap-4 mt-4">
              <div><label class="ilbl">Bank charges</label><div class="iaddon"><span>Rs</span><input type="number" min="0" step="0.01" class="iin num" x-model="pay.f.bank_charges_lkr"></div><div class="ihint">TT commission, SWIFT fees — added to landed cost.</div></div>
              <div class="rounded-[12px] px-4 py-3 self-start" style="background:var(--i-acc-soft);border:1px solid #a7f3d0">
                <div class="text-[10.5px] font-extrabold uppercase tracking-wider" style="color:var(--i-acc)">Total LKR out of our account</div>
                <div class="text-[18px] font-extrabold num mt-0.5" x-text="IMP.lkr((+pay.f.amount_lkr || 0) + (+pay.f.bank_charges_lkr || 0))"></div>
                <div class="text-[11.5px] imuted num" x-text="'@ ' + IMP.rate(pay.f.rate) + (+pay.f.bank_charges_lkr ? ' · incl. ' + IMP.lkr(pay.f.bank_charges_lkr, 0) + ' charges' : '')"></div>
              </div>
            </div>

            <div class="isec">Paid by</div>
            <div class="ichoice">
              <button type="button" :class="pay.f.method === 'tt' ? 'on' : ''" @click="pay.f.method = 'tt'"><span class="ic" x-html="IMP.icon('cash')"></span><span><b>TT</b><small>Telegraphic transfer from Sri Lanka</small></span></button>
              <button type="button" :class="pay.f.method === 'local_transfer' ? 'on' : ''" @click="pay.f.method = 'local_transfer'"><span class="ic" x-html="IMP.icon('building')"></span><span><b>Local transfer</b></span></button>
            </div>
            <div class="grid sm:grid-cols-3 gap-4 mt-4">
              <div><label class="ilbl">Through bank</label><input class="iin" x-model="pay.f.bank_name" list="imp-banks" placeholder="e.g. Commercial Bank"></div>
              <div><label class="ilbl">From account</label><input class="iin" x-model="pay.f.from_account" placeholder="Account no. / name"></div>
              <div><label class="ilbl">Reference</label><input class="iin num" x-model="pay.f.reference_no" placeholder="TT ref / UTR / SWIFT"></div>
            </div>
            <datalist id="imp-banks"><template x-for="b in banks" :key="b.id"><option :value="b.name"></option></template></datalist>
            <label class="ilbl mt-4">Description &amp; notes</label>
            <textarea class="iin" rows="2" x-model="pay.f.description" placeholder="Purpose, intermediary bank, anything the auditor should know…"></textarea>

            <div class="isec">Payment proof</div>
            <div class="ifiles mb-2" x-show="pay.files.length">
              <template x-for="(fl, i) in pay.files" :key="i"><div class="ifile"><div class="th" x-text="IMP.ext(fl.name)"></div><div class="min-w-0"><div class="nm" x-text="fl.name"></div><div class="sz" x-text="IMP.fileSize(fl.size)"></div></div><button type="button" class="x" @click="pay.files.splice(i, 1)" x-html="IMP.icon('x', 'w-3.5 h-3.5')"></button></div></template>
            </div>
            <label class="idrop" @dragover.prevent @drop.prevent="pay.files.push(...$event.dataTransfer.files)">
              <input type="file" class="hidden" multiple accept=".pdf,.jpg,.jpeg,.png,.webp,.heic" @change="pay.files.push(...$event.target.files); $event.target.value = ''">
              <div class="flex items-center justify-center" style="color:var(--i-acc)" x-html="IMP.icon('upload', 'w-5 h-5')"></div>
              <div class="t mt-1">Attach the TT advice / transfer slip</div><div class="s">PDF or image · up to 20 MB each</div>
            </label>
            <div class="ierr mt-4" x-show="pay.error" x-text="pay.error"></div>
          </div>
          <div class="imodal-ft">
            <button class="ibtn" @click="pay.open = false">Cancel</button>
            <button class="ibtn pri" @click="savePayment()" :disabled="pay.saving"><span class="ispin" x-show="pay.saving"></span> <span x-text="pay.id ? 'Save payment' : 'Record payment'"></span></button>
          </div>
        </div>
      </div>
    </div>
  </template>

  {{-- ═══ Tracking update modal ═══ --}}
  <template x-if="ev.open">
    <div>
      <div class="ibackdrop" @click="ev.open = false"></div>
      <div class="imodal-wrap" @keydown.escape.window="ev.open = false">
        <div class="imodal" @click.stop>
          <div class="imodal-hd"><div><h3>Add tracking update</h3><p>Shows in the shipment tracking log for this order.</p></div><button class="ix" @click="ev.open = false" x-html="IMP.icon('x', 'w-5 h-5')"></button></div>
          <div class="imodal-bd">
            <div class="grid sm:grid-cols-2 gap-4">
              <div class="sm:col-span-2"><label class="ilbl">Status <span class="req">*</span></label><input class="iin" x-model="ev.f.status" list="imp-ev-status" placeholder="e.g. In transit"></div>
              <div><label class="ilbl">Date &amp; time <span class="req">*</span></label><input type="datetime-local" class="iin" x-model="ev.f.event_at"></div>
              <div><label class="ilbl">Location</label><input class="iin" x-model="ev.f.location" placeholder="e.g. Chennai hub"></div>
              <div class="sm:col-span-2"><label class="ilbl">Event</label><textarea class="iin" rows="2" x-model="ev.f.description" placeholder="Consignment in transit to next hub — Chennai"></textarea></div>
            </div>
            <datalist id="imp-ev-status"><template x-for="s in ['In transit', 'Reached hub', 'Arrived at destination', 'Out for delivery', 'Delivered to port', 'Loaded on vessel', 'Vessel departed', 'Arrived Colombo', 'Under customs inspection', 'Delayed', 'Note']" :key="s"><option :value="s"></option></template></datalist>
            <div class="ierr mt-4" x-show="ev.error" x-text="ev.error"></div>
          </div>
          <div class="imodal-ft"><button class="ibtn" @click="ev.open = false">Cancel</button><button class="ibtn pri" @click="saveEvent()" :disabled="ev.saving">Add update</button></div>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection

@push('scripts')
<script>
function impOrder(id) {
  const NUM_ITEM = ['qty', 'unit_price_inr', 'packing_charge_inr', 'net_weight_kg', 'gross_weight_kg', 'length_cm', 'width_cm', 'height_cm', 'cbm'];
  let keySeq = 0;

  return {
    id, loading: true, order: null, milestones: {}, summary: {}, meta: null, liveRate: {}, banks: [], dayRates: {},
    f: {}, base: {}, items: [], baseItems: '[]',
    step: 'po', showAllEvents: false, newCo: { open: false }, portOther: false,
    pay: { open: false }, ev: { open: false },
    can: { manage: false, delete: false },

    steps: [
      { key: 'po', n: 1, t: 'Purchase Order' },
      { key: 'company', n: 2, t: 'Company & Proforma' },
      { key: 'machines', n: 3, t: 'Machines & Prices' },
      { key: 'payments', n: 4, t: 'Payments' },
      { key: 'specs', n: 5, t: 'Specifications' },
      { key: 'packing', n: 6, t: 'Wooden Packing' },
      { key: 'transport', n: 7, t: 'Transport' },
      { key: 'port', n: 8, t: 'Chennai / Mumbai Port' },
      { key: 'cargo', n: 9, t: 'Cargo & Clearance' },
      { key: 'delivery', n: 10, t: 'Forklift & Transport' },
      { key: 'summary', n: '★', t: 'Machine Summary', final: true },
    ],
    ports: [
      { key: 'chennai', label: 'Chennai Port', sub: 'Tamil Nadu' },
      { key: 'mumbai', label: 'Mumbai Port', sub: 'Nhava Sheva / JNPT' },
      { key: 'mundra', label: 'Mundra Port', sub: 'Gujarat' },
      { key: 'other', label: 'Other port', sub: 'Enter the name' },
    ],

    async init() {
      const qs = new URLSearchParams(location.search).get('step');
      if (this.steps.some(s => s.key === qs)) this.step = qs;
      try {
        const [meta, d] = await Promise.all([
          apiFetch('/imports/meta').then(r => r.json()),
          apiFetch('/imports/' + this.id).then(r => r.json()),
        ]);
        this.meta = meta; this.liveRate = meta.rate ?? {}; this.can = meta.can;
        this.hydrate(d, true);
        document.title = d.order.po_no + ' · Machine Imports';
        loadBanks().then(b => this.banks = b || []);
      } catch (e) { /* not found / no access — the empty state shows */ }
      finally { this.loading = false; }
    },

    // ── State ──
    formOf(o) {
      const f = {};
      Object.keys(o).forEach(k => {
        if (['supplier', 'items', 'payments', 'documents', 'events', 'creator'].includes(k)) return;
        f[k] = o[k] === null || o[k] === undefined ? '' : o[k];
      });
      f.po_at = IMP.toInput(o.po_at);
      f.supplier_id = o.supplier_id ? String(o.supplier_id) : '';
      ['transport_amount_inr', 'port_charge_inr', 'cargo_rate_per_kg', 'cargo_clearance_charge', 'cargo_other_charges', 'forklift_charge', 'local_transport_charge']
        .forEach(k => { if (+f[k] === 0) f[k] = ''; });
      ['rate_inr_lkr', 'transport_rate', 'port_rate'].forEach(k => { if (f[k] !== '') f[k] = +f[k]; });
      return f;
    },
    itemsOf(o) {
      return o.items.map(it => {
        const x = { ...it, _k: ++keySeq, specifications: SpecLib.rows(it.specifications) };
        NUM_ITEM.forEach(k => { x[k] = it[k] === null || it[k] === undefined ? '' : +it[k]; });
        if (x.packing_charge_inr === 0) x.packing_charge_inr = '';
        ['model', 'description', 'spec_notes'].forEach(k => { if (x[k] === null) x[k] = ''; });
        return x;
      });
    },
    itemsKey(list) { return JSON.stringify(list.map(({ _k, documents, created_at, updated_at, ...rest }) => ({ ...rest, specifications: SpecLib.payload(rest.specifications || []) }))); },
    /** Apply a server response. Local edits the user hasn't saved yet survive (unless `force`). */
    hydrate(d, force = false, taken = []) {
      const nf = this.formOf(d.order);
      if (force) { this.f = nf; }
      else {
        const merged = { ...nf };
        Object.keys(this.f).forEach(k => { if (!taken.includes(k) && k in this.base && this.f[k] !== this.base[k]) merged[k] = this.f[k]; });
        this.f = merged;
      }
      this.base = { ...nf };
      const ni = this.itemsOf(d.order);
      if (force || this.itemsKey(this.items) === this.baseItems) this.items = ni;
      else { // keep unsaved edits, but refresh the documents attached to each saved item
        this.items.forEach(it => { const s = d.order.items.find(x => x.id === it.id); if (s) it.documents = s.documents; });
      }
      this.baseItems = this.itemsKey(ni);
      this.order = d.order; this.milestones = d.milestones; this.summary = d.summary;
    },
    async refresh() { this.hydrate(await apiFetch('/imports/' + this.id).then(r => r.json())); },
    go(key) {
      this.step = key;
      const u = new URL(location.href); u.searchParams.set('step', key); history.replaceState(null, '', u);
      document.querySelector('.irail')?.closest('.grid')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
    },

    // ── Saving ──
    payloadFor(keys) {
      const body = {};
      keys.forEach(k => {
        let v = this.f[k];
        if (typeof v === 'string') v = v.trim();
        body[k] = v === '' ? null : v;
      });
      if ('po_at' in body && body.po_at) body.po_at = body.po_at.replace('T', ' ');
      return body;
    },
    async saveFields(keys, msg, next) {
      try {
        const d = await apiFetch('/imports/' + this.id, { method: 'PATCH', body: JSON.stringify(this.payloadFor(keys)) }).then(r => r.json());
        this.hydrate(d, false, keys);
        toast(msg);
        if (next) this.go(next);
        return true;
      } catch (e) { toast(e.message, 'error'); return false; }
    },
    async saveItems(msg, next, alsoFields = []) {
      const bad = this.items.findIndex(it => !String(it.name || '').trim());
      if (bad >= 0) { toast('Machine ' + (bad + 1) + ' needs a name', 'error'); this.go('machines'); return; }
      const n = v => v === '' || v === null || v === undefined ? null : +v;
      const items = this.items.map(it => ({
        id: it.id ?? null, name: it.name.trim(), model: it.model || null, description: it.description || null,
        qty: Math.max(1, parseInt(it.qty) || 1), unit_price_inr: n(it.unit_price_inr) ?? 0,
        specifications: SpecLib.payload(it.specifications),
        spec_notes: it.spec_notes || null, packing_charge_inr: n(it.packing_charge_inr) ?? 0,
        net_weight_kg: n(it.net_weight_kg), gross_weight_kg: n(it.gross_weight_kg),
        length_cm: n(it.length_cm), width_cm: n(it.width_cm), height_cm: n(it.height_cm), cbm: n(it.cbm),
      }));
      try {
        let d = await apiFetch('/imports/' + this.id + '/items', { method: 'PUT', body: JSON.stringify({ items }) }).then(r => r.json());
        if (alsoFields.length) {
          d = await apiFetch('/imports/' + this.id, { method: 'PATCH', body: JSON.stringify(this.payloadFor(alsoFields)) }).then(r => r.json());
        }
        this.items = []; this.baseItems = '[]'; // take the server's items (with ids)
        this.hydrate(d, false, alsoFields);
        toast(msg);
        if (next) this.go(next);
      } catch (e) { toast(e.message, 'error'); }
    },

    // ── Step status ──
    stepState(key) {
      const o = this.order, s = this.summary;
      if (!o) return '';
      const items = o.items, has = v => v !== null && v !== '' && v !== undefined && +v !== 0;
      switch (key) {
        case 'po': return o.po_at && +o.rate_inr_lkr > 0 ? 'done' : '';
        case 'company': return o.supplier_id && this.docs('proforma').length ? 'done' : (o.supplier_id ? 'part' : '');
        case 'machines': return items.length && items.every(i => +i.unit_price_inr > 0) ? 'done' : (items.length ? 'part' : '');
        case 'payments': return s.supplier_inr > 0 && s.balance_inr <= 0 ? 'done' : (o.payments.length ? 'part' : '');
        case 'specs': { const c = items.filter(i => (i.specifications || []).length).length; return items.length && c === items.length ? 'done' : (c ? 'part' : ''); }
        case 'packing': { const c = items.filter(i => has(i.gross_weight_kg) && has(i.cbm)).length; return o.packed_on && items.length && c === items.length ? 'done' : (c || o.packed_on ? 'part' : ''); }
        case 'transport': return o.dispatched_on ? 'done' : (o.transport_route || o.transporter_name ? 'part' : '');
        case 'port': return o.port_collected_on ? 'done' : (o.port_arrived_on || o.port_name ? 'part' : '');
        case 'cargo': return o.cargo_cleared_on ? 'done' : (o.cargo_shipped_on || o.cargo_agent ? 'part' : '');
        case 'delivery': return o.delivered_on ? 'done' : (has(o.forklift_charge) || has(o.local_transport_charge) ? 'part' : '');
      }
      return '';
    },
    stepSub(key) {
      const o = this.order, s = this.summary;
      switch (key) {
        case 'po': return IMP.date(o.po_at) + ' · @ ' + IMP.rate(o.rate_inr_lkr);
        case 'company': return o.supplier?.name ?? 'Choose supplier';
        case 'machines': return o.items.length ? o.items.length + ' machine' + (o.items.length > 1 ? 's' : '') + ' · ' + IMP.inrShort(s.machines_inr) : 'Add machines';
        case 'payments': return s.supplier_inr > 0 ? s.paid_percent + '% paid' : 'No amount yet';
        case 'specs': return o.items.filter(i => (i.specifications || []).length).length + ' / ' + o.items.length + ' specified';
        case 'packing': return o.packed_on ? 'Packed ' + IMP.date(o.packed_on) + (s.gross_weight_kg > 0 ? ' · ' + IMP.num(s.gross_weight_kg) + ' kg' : '') : (s.gross_weight_kg > 0 ? IMP.num(s.gross_weight_kg) + ' kg · ' + IMP.num(s.cbm, 2) + ' CBM' : 'Weights & CBM');
        case 'transport': return o.dispatched_on ? 'Dispatched ' + IMP.date(o.dispatched_on) : (o.transport_route ? this.routeLabel() : 'Ahmedabad → port');
        case 'port': return o.port_collected_on ? 'Collected ' + IMP.date(o.port_collected_on) : (o.port_name ? this.portLabel(o.port_name) : 'Collection & charges');
        case 'cargo': return o.cargo_cleared_on ? 'Cleared ' + IMP.date(o.cargo_cleared_on) : (o.cargo_shipped_on ? 'Shipped ' + IMP.date(o.cargo_shipped_on) : 'Freight & clearance');
        case 'delivery': return o.delivered_on ? 'Delivered ' + IMP.date(o.delivered_on) : 'Forklift & local transport';
        case 'summary': return IMP.lkrShort(s.landed_lkr) + ' landed';
      }
    },

    // ── Tracking ──
    nodeState(i) {
      const cur = this.order.stage === 'cancelled' ? -1 : IMP.stageIndex(this.order.stage);
      const key = IMP.MILESTONES[i].key;
      if (i === cur && key !== 'delivered') return 'current';
      return this.milestones[key] ? 'done' : '';
    },
    origin() { const o = this.order; return o.transport_from || o.supplier?.city || 'India'; },
    routeLabel() { return { ahmedabad_chennai: 'Ahmedabad → Chennai', mundra_port: 'Mundra Port', other: (this.order.transport_from || '…') + ' → ' + (this.order.transport_to || '…') }[this.order.transport_route] ?? ''; },
    portLabel(p) { return { chennai: 'Chennai Port', mumbai: 'Mumbai Port', mundra: 'Mundra Port' }[p] ?? p; },
    transitDays() {
      const o = this.order; if (!o) return null;
      const end = o.delivered_on || IMP.today();
      return IMP.daysBetween(String(o.po_at).slice(0, 10), end);
    },
    timeline() {
      const o = this.order, s = this.summary, ev = [];
      if (!o) return ev;
      const sh = s.shared || {}, rate = +o.rate_inr_lkr || 0;
      // What was paid (or is owed) at this stage. `info` = shown for reference, already inside the supplier bill.
      const P = (inr, lkr, note = '', info = false) => (+inr > 0 || +lkr > 0) ? { inr: +inr || 0, lkr: +lkr || 0, note, info } : null;
      const paidNote = d => d ? 'Paid ' + IMP.date(d) : 'Not paid yet';
      ev.push({ status: 'PO PLACED', at: o.po_at, text: 'Purchase order ' + o.po_no + ' placed with ' + (o.supplier?.name ?? 'the supplier') + (o.supplier_ref ? ' · proforma ' + o.supplier_ref : ''),
        pay: P(s.supplier_inr, s.supplier_inr * rate, 'Order value', true) });
      o.payments.forEach(p => ev.push({ status: this.kindLabel(p.kind).toUpperCase() + ' PAYMENT', at: p.paid_on,
        text: IMP.inr(p.amount_inr) + ' (' + IMP.lkr(p.amount_lkr, 0) + ' @ ' + IMP.rate(p.rate) + ') sent by ' + (p.method === 'tt' ? 'TT' : 'local transfer') + (p.bank_name ? ' through ' + p.bank_name : ''),
        pay: P(p.amount_inr, p.amount_lkr, +p.bank_charges_lkr > 0 ? '+ ' + IMP.lkr(p.bank_charges_lkr, 0) + ' charges' : '@ ' + IMP.rate(p.rate)) }));
      if (o.packed_on) ev.push({ status: 'PACKED', at: o.packed_on, text: 'Machines packed in wooden crates' + (s.gross_weight_kg ? ' · ' + IMP.num(s.gross_weight_kg) + ' kg' : '') + (s.cbm ? ' · ' + IMP.num(s.cbm, 3) + ' CBM' : ''),
        pay: P(s.packing_inr, s.packing_inr * rate, 'In supplier bill', true) });
      if (o.dispatched_on) ev.push({ status: 'IN-TRANSIT', at: o.dispatched_on, text: 'Consignment dispatched ' + (o.transport_from || 'from supplier') + ' → ' + (o.transport_to || 'port') + (o.transporter_name ? ' by ' + o.transporter_name : '') + (o.tracking_no ? ' · waybill ' + o.tracking_no : ''),
        pay: P(o.transport_amount_inr, sh.transport, paidNote(o.transport_paid_on) + ' @ ' + IMP.rate(+o.transport_rate || rate)) });
      if (o.port_arrived_on) ev.push({ status: 'ARRIVED AT PORT', at: o.port_arrived_on, text: 'Consignment arrived at ' + this.portLabel(o.port_name || 'the port'),
        pay: o.port_collected_on ? null : P(o.port_charge_inr, sh.port, 'Port charge @ ' + IMP.rate(+o.port_rate || rate)) });
      if (o.port_collected_on) ev.push({ status: 'COLLECTED', at: o.port_collected_on, text: 'Collected at ' + this.portLabel(o.port_name || 'the port') + (o.port_agent ? ' by ' + o.port_agent : ''),
        pay: P(o.port_charge_inr, sh.port, 'Port charge @ ' + IMP.rate(+o.port_rate || rate)) });
      if (o.cargo_shipped_on) ev.push({ status: 'CARGO SHIPPED', at: o.cargo_shipped_on, text: 'Shipped to Sri Lanka' + (o.cargo_mode ? ' by ' + o.cargo_mode : '') + (o.cargo_agent ? ' · ' + o.cargo_agent : '') + (o.cargo_ref ? ' · ' + o.cargo_ref : ''),
        pay: P(0, sh.freight, 'Freight' + (+o.cargo_rate_per_kg > 0 ? ' @ ' + IMP.lkr(o.cargo_rate_per_kg, 0) + '/kg' : '')) });
      if (o.cargo_arrived_on) ev.push({ status: 'ARRIVED COLOMBO', at: o.cargo_arrived_on, text: 'Cargo arrived in Colombo' });
      if (o.cargo_cleared_on) ev.push({ status: 'CLEARED', at: o.cargo_cleared_on, text: 'Customs clearance completed' + (o.cargo_agent ? ' by ' + o.cargo_agent : ''),
        pay: P(0, (+sh.clearance || 0) + (+sh.cargo_other || 0), +sh.cargo_other > 0 ? 'Clearance + other charges' : 'Clearance charge') });
      if (o.delivered_on) ev.push({ status: 'DELIVERED', at: o.delivered_on, text: 'Machines delivered' + (o.delivered_to ? ' to ' + o.delivered_to : ''),
        pay: P(0, (+sh.forklift || 0) + (+sh.local_transport || 0), 'Forklift & local transport') });
      if (o.cancelled_at) ev.push({ status: 'CANCELLED', at: o.cancelled_at, text: 'Order cancelled' });
      (o.events || []).forEach(e => ev.push({ status: e.status.toUpperCase(), at: e.event_at, text: e.description || '', location: e.location, id: e.id, manual: true, by: e.creator?.name }));
      return ev.sort((a, b) => String(b.at || '').localeCompare(String(a.at || '')));
    },
    /** LKR actually gone out on this order so far: supplier payments + every charge recorded on the steps. */
    spentSoFar() {
      const s = this.summary; if (!s) return 0;
      return (+s.paid_lkr || 0) + Object.values(s.shared || {}).reduce((a, v) => a + (+v || 0), 0);
    },
    openEvent() { this.ev = { open: true, saving: false, error: '', f: { status: '', event_at: IMP.nowLocal(), location: '', description: '' } }; },
    async saveEvent() {
      const e = this.ev; e.error = '';
      if (!e.f.status.trim()) return e.error = 'Enter a status.';
      e.saving = true;
      try {
        await apiFetch('/imports/' + this.id + '/events', { method: 'POST', body: JSON.stringify({ ...e.f, event_at: e.f.event_at.replace('T', ' ') }) });
        e.open = false; toast('Tracking update added'); await this.refresh();
      } catch (err) { e.error = err.message; } finally { e.saving = false; }
    },
    async removeEvent(eid) {
      if (!confirm('Remove this tracking update?')) return;
      await apiFetch('/imports/events/' + eid, { method: 'DELETE' }); toast('Update removed'); this.refresh();
    },
    copy(t) { navigator.clipboard?.writeText(t).then(() => toast('Copied')); },

    // ── Money helpers ──
    rate() { return +this.f.rate_inr_lkr || 0; },
    machinesInr() { return this.items.reduce((a, it) => a + (+it.qty || 0) * (+it.unit_price_inr || 0), 0); },
    packingInr() { return this.items.reduce((a, it) => a + (+it.packing_charge_inr || 0), 0); },
    itemsSum(k) { return this.items.reduce((a, it) => a + (+it.qty || 0) * (+it[k] || 0), 0); },
    cargoFreight() { return (+this.f.cargo_weight_kg || 0) * (+this.f.cargo_rate_per_kg || 0); },
    sumCost(k) { return this.summary.lines.reduce((a, l) => a + l.costs[k], 0); },
    // ── Rate of the day ── each payment converts at the market rate of the day it was made (editable).
    /** Market rate for a date (YYYY-MM-DD): number, null while loading or when none was found. */
    dayRate(d) {
      if (!d) return null;
      if (!(d in this.dayRates)) this.loadDayRate(d);
      return this.dayRates[d]?.rate ?? null;
    },
    async loadDayRate(d) {
      if (!d || d in this.dayRates || (this._rateReq ??= {})[d]) return this._rateReq?.[d];
      return this._rateReq[d] = apiFetch('/imports/rate?date=' + d).then(r => r.json())
        .catch(() => ({ rate: null, source: 'unavailable' }))
        .then(r => { this.dayRates = { ...this.dayRates, [d]: r }; delete this._rateReq[d]; return r; });
    },
    rateNote(d, word = 'date') {
      if (!d) return 'Enter the ' + word + ' to get that day\'s rate';
      const r = this.dayRates[d];
      if (r === undefined) { this.dayRate(d); return 'Getting the rate for ' + IMP.date(d) + '…'; }
      if (!r.rate) return 'No market rate found for ' + IMP.date(d) + ' — type it in';
      return (r.source === 'live' ? 'Today\'s market rate ' : r.source === 'saved' ? 'Last saved rate ' : 'Market rate on ' + IMP.date(r.date || d) + ': ') + IMP.rate(r.rate);
    },
    /** A date was picked: put that day's market rate into the field (the user can still change it). */
    async autoRate(field, d) {
      if (!d) return;
      const r = await this.loadDayRate(d) ?? this.dayRates[d];
      if (r?.rate) this.f[field] = r.rate;
    },
    async payDateRate() {
      const d = this.pay.f.paid_on; if (!d) return;
      const r = await this.loadDayRate(d) ?? this.dayRates[d];
      if (r?.rate && this.pay.open) { this.pay.f.rate = r.rate; this.payRate(); }
    },
    poDate() { return String(this.f.po_at || '').slice(0, 10); },
    portDate() { return this.f.port_collected_on || this.f.port_arrived_on || ''; },
    usePoDateRate() {
      const d = this.poDate(), r = this.dayRates[d]; if (!r?.rate) return;
      this.f.rate_inr_lkr = r.rate; this.f.rate_date = r.date || d;
      this.f.rate_source = r.source === 'historical' ? 'market' : (r.source === 'live' ? 'live' : 'saved');
    },
    /** LKR of an INR charge at its own rate (falls back to the PO rate). */
    chargeLkr(rateField, amountField) { const a = +this.f[amountField] || 0; return a ? +(a * (+this.f[rateField] || this.rate())).toFixed(2) : 0; },
    /** The LKR actually paid was typed: work the rate out from it. */
    setChargeLkr(rateField, amountField, v) { const a = +this.f[amountField] || 0; if (a > 0 && +v > 0) this.f[rateField] = +(v / a).toFixed(6); },

    // ── Machines ──
    addItem() { this.items.push({ _k: ++keySeq, id: null, name: '', model: '', description: '', qty: 1, unit_price_inr: '', specifications: SpecLib.rows([]), spec_notes: '', packing_charge_inr: '', net_weight_kg: '', gross_weight_kg: '', length_cm: '', width_cm: '', height_cm: '', cbm: '', documents: [] }); },
    removeItem(i) {
      const it = this.items[i];
      if (it.id && !confirm('Remove ' + (it.name || 'this machine') + '? Its specifications, packing details and images go too, once you save.')) return;
      this.items.splice(i, 1);
    },
    autoCbm(it) { if (+it.length_cm > 0 && +it.width_cm > 0 && +it.height_cm > 0) it.cbm = +(it.length_cm * it.width_cm * it.height_cm / 1e6).toFixed(4); },
    itemById(iid) { return this.order.items.find(i => i.id === iid); },

    // ── Company ──
    suppliers() {
      const list = [...(this.meta?.suppliers ?? [])];
      if (this.order?.supplier && !list.some(s => s.id === this.order.supplier.id)) list.unshift(this.order.supplier);
      return list;
    },
    selectedSupplier() {
      const id = +this.f.supplier_id;
      return this.order?.supplier?.id === id ? this.order.supplier : this.suppliers().find(s => s.id === id);
    },
    async saveNewCompany() {
      const c = this.newCo;
      if (!c.name.trim()) return toast('Enter the company name', 'error');
      try {
        const { open, ...body } = c;
        const s = await apiFetch('/imports/suppliers', { method: 'POST', body: JSON.stringify(body) }).then(r => r.json());
        this.meta.suppliers.push(s); this.f.supplier_id = String(s.id); this.newCo = { open: false };
        await this.saveFields(['supplier_id'], s.name + ' added and selected');
      } catch (e) { toast(e.message, 'error'); }
    },

    // ── Transport / port ──
    pickRoute(r) {
      const f = this.f; f.transport_route = r;
      if (r === 'ahmedabad_chennai') { f.transport_from = f.transport_from || 'Ahmedabad'; f.transport_to = 'Chennai'; if (!f.port_name) f.port_name = 'chennai'; }
      if (r === 'mundra_port') { f.transport_from = f.transport_from || 'Ahmedabad'; f.transport_to = 'Mundra Port'; if (!f.port_name) f.port_name = 'mundra'; }
    },
    portKey() { const p = this.f.port_name; if (['chennai', 'mumbai', 'mundra'].includes(p)) return p; return this.portOther || p ? 'other' : ''; },
    pickPort(k) {
      if (k === 'other') { this.portOther = true; if (['chennai', 'mumbai', 'mundra'].includes(this.f.port_name)) this.f.port_name = ''; }
      else { this.portOther = false; this.f.port_name = k; }
    },

    // ── Documents ──
    docs(cat, extra = {}) {
      return (this.order?.documents ?? []).filter(d => d.category === cat
        && (extra.item_id === undefined || d.item_id === extra.item_id)
        && (extra.payment_id === undefined || d.payment_id === extra.payment_id));
    },
    async uploadDocs(files, category, extra = {}) {
      const list = Array.from(files || []);
      if (!list.length) return;
      showGlobalLoading('Uploading ' + list.length + ' file' + (list.length > 1 ? 's' : '') + '…');
      let ok = 0;
      try {
        for (const file of list) { if (await IMP.upload(this.id, file, category, extra)) ok++; }
      } catch (e) { toast(e.message, 'error'); }
      finally { hideGlobalLoading(); }
      if (ok) { toast(ok + ' file' + (ok > 1 ? 's' : '') + ' uploaded'); await this.refresh(); }
    },
    async removeDoc(d) {
      if (!confirm('Delete ' + d.file_name + '?')) return;
      await apiFetch('/imports/documents/' + d.id, { method: 'DELETE' });
      toast('File deleted'); this.refresh();
    },

    // ── Payments ──
    kindLabel(k) { return { full: 'Full', advance: 'Advance', balance: 'Balance' }[k] ?? k; },
    kindStyle(k) { return { full: 'background:#dcfce7;color:#15803d', advance: 'background:#eef2ff;color:#4338ca', balance: 'background:#fffbeb;color:#b45309' }[k]; },
    openPayment(p = null) {
      const o = this.order;
      const kind = p?.kind ?? (o.payment_terms === 'full' ? 'full' : (o.payments.some(x => x.kind === 'advance') ? 'balance' : 'advance'));
      this.pay = {
        open: true, id: p?.id ?? null, saving: false, error: '', files: [], src: 'inr',
        f: p ? { kind: p.kind, paid_on: p.paid_on, amount_inr: +p.amount_inr, rate: +p.rate, amount_lkr: +p.amount_lkr, method: p.method,
                 bank_name: p.bank_name ?? '', from_account: p.from_account ?? '', reference_no: p.reference_no ?? '', bank_charges_lkr: +p.bank_charges_lkr || '', description: p.description ?? '' }
             : { kind, paid_on: IMP.today(), amount_inr: '', rate: this.liveRate.rate || +o.rate_inr_lkr, amount_lkr: '', method: 'tt',
                 bank_name: '', from_account: '', reference_no: '', bank_charges_lkr: '', description: '' },
      };
      if (!p) this.suggestAmount();
    },
    suggestAmount() {
      if (this.pay.id) return;
      const s = this.summary, pf = this.pay.f, pct = +this.order.advance_percent || 0;
      const remaining = Math.max(0, s.balance_inr);
      if (pf.kind === 'advance' && pct > 0) pf.amount_inr = Math.min(remaining, Math.round(s.supplier_inr * pct / 100 * 100) / 100) || '';
      else pf.amount_inr = remaining || '';
      this.payInr();
    },
    // INR ⇄ LKR are linked through the rate; `src` remembers which one the user typed last.
    payInr() { const f = this.pay.f; this.pay.src = 'inr'; f.amount_lkr = +f.amount_inr > 0 && +f.rate > 0 ? +(f.amount_inr * f.rate).toFixed(2) : ''; },
    payLkr() { const f = this.pay.f; this.pay.src = 'lkr'; f.amount_inr = +f.amount_lkr > 0 && +f.rate > 0 ? +(f.amount_lkr / f.rate).toFixed(2) : ''; },
    payRate() { const src = this.pay.src; src === 'lkr' ? this.payLkr() : this.payInr(); },
    deriveRate() { const f = this.pay.f; f.rate = +(f.amount_lkr / f.amount_inr).toFixed(6); },
    async savePayment() {
      const p = this.pay; p.error = '';
      if (!(+p.f.amount_inr > 0) || !(+p.f.amount_lkr > 0)) return p.error = 'Enter the amount — in LKR or INR.';
      if (!(+p.f.rate > 0)) return p.error = 'Enter the exchange rate applied.';
      if (!p.f.paid_on) return p.error = 'Pick the payment date.';
      p.saving = true;
      const body = { ...p.f };
      ['amount_lkr', 'bank_charges_lkr'].forEach(k => { if (body[k] === '' || body[k] === null) body[k] = null; });
      try {
        const saved = await apiFetch(p.id ? '/imports/payments/' + p.id : '/imports/' + this.id + '/payments', { method: p.id ? 'PUT' : 'POST', body: JSON.stringify(body) }).then(r => r.json());
        for (const file of p.files) await IMP.upload(this.id, file, 'payment_proof', { payment_id: saved.id });
        p.open = false; toast(p.id ? 'Payment updated' : 'Payment recorded'); await this.refresh();
      } catch (e) { p.error = e.message; } finally { p.saving = false; }
    },
    async removePayment(pmt) {
      if (!confirm('Delete this ' + this.kindLabel(pmt.kind).toLowerCase() + ' payment of ' + IMP.inr(pmt.amount_inr) + ' and its proofs?')) return;
      await apiFetch('/imports/payments/' + pmt.id, { method: 'DELETE' }); toast('Payment deleted'); this.refresh();
    },

    // ── Summary ──
    async setBasis(b) { if (this.order.allocation_basis === b) return; this.f.allocation_basis = b; await this.saveFields(['allocation_basis'], 'Shared costs split by ' + b); },
    composition() {
      const s = this.summary, sh = s.shared ?? {};
      const machine = s.lines?.reduce((a, l) => a + l.costs.machine, 0) ?? 0, packing = s.lines?.reduce((a, l) => a + l.costs.packing, 0) ?? 0;
      const parts = [
        { key: 'machine', label: 'Machines', value: machine, color: '#0b1d33' },
        { key: 'packing', label: 'Packing', value: packing, color: '#b45309' },
        { key: 'transport', label: 'India transport', value: sh.transport, color: '#0369a1' },
        { key: 'port', label: 'Port', value: sh.port, color: '#0e7490' },
        { key: 'freight', label: 'Cargo freight', value: sh.freight, color: '#4f46e5' },
        { key: 'clearance', label: 'Clearance', value: sh.clearance, color: '#7c3aed' },
        { key: 'cargo_other', label: 'Cargo other', value: sh.cargo_other, color: '#a855f7' },
        { key: 'forklift', label: 'Forklift', value: sh.forklift, color: '#059669' },
        { key: 'local_transport', label: 'Local transport', value: sh.local_transport, color: '#10b981' },
        { key: 'bank_charges', label: 'Bank charges', value: sh.bank_charges, color: '#94a3b8' },
      ].filter(p => p.value > 0);
      const total = parts.reduce((a, p) => a + p.value, 0) || 1;
      return parts.map(p => ({ ...p, pct: p.value / total * 100 }));
    },
    lineRows(l) {
      const c = l.costs;
      return [
        { label: 'Machine (at rates paid)', value: c.machine, color: '#0b1d33' },
        { label: 'Wooden packing', value: c.packing, color: '#b45309' },
        { label: 'India transport + port', value: c.transport + c.port, color: '#0369a1' },
        { label: 'Cargo freight', value: c.freight, color: '#4f46e5' },
        { label: 'Clearance & cargo other', value: c.clearance + c.cargo_other, color: '#7c3aed' },
        { label: 'Forklift + local transport', value: c.forklift + c.local_transport, color: '#059669' },
        { label: 'Bank charges', value: c.bank_charges, color: '#94a3b8' },
      ].filter(r => r.value > 0);
    },
    printSummary() { this.go('summary'); setTimeout(() => window.print(), 350); },

    // ── Order actions ──
    async toggleCancel() {
      const cancel = !this.order.cancelled_at;
      if (cancel && !confirm('Cancel ' + this.order.po_no + '? You can restore it later.')) return;
      try {
        const d = await apiFetch('/imports/' + this.id, { method: 'PATCH', body: JSON.stringify({ cancelled: cancel }) }).then(r => r.json());
        this.hydrate(d); toast(cancel ? 'Order cancelled' : 'Order restored');
      } catch (e) { toast(e.message, 'error'); }
    },
    async destroy() {
      if (!confirm('Delete ' + this.order.po_no + ' permanently from the list? This cannot be undone from the app.')) return;
      await apiFetch('/imports/' + this.id, { method: 'DELETE' });
      toast('Order deleted'); window.location.href = BASE + '/imports';
    },
  };
}
</script>
@endpush
