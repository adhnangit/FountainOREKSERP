@extends('layouts.app')
@section('title', 'CRM · Quotation')
@section('page-title', 'CRM — Quotation Builder')
@section('page-desc', 'Start from a predefined template, adjust, preview and send')

@section('content')
@include('crm._shared')
<style>
  .qb-item { border:1px solid var(--c-line); border-radius:14px; padding:12px; background:var(--c-card); display:grid; grid-template-columns:76px 1fr; gap:12px; }
  .qb-img { width:76px; height:64px; border-radius:10px; border:1.5px dashed var(--c-line); display:flex; align-items:center; justify-content:center; overflow:hidden; cursor:pointer; color:var(--c-ink3); background:var(--c-soft); position:relative; }
  .qb-img img { width:100%; height:100%; object-fit:cover; }
  .qb-img:hover { border-color:#818cf8; }
  .qb-pick { position:absolute; z-index:30; left:0; right:0; top:calc(100% + 4px); max-height:290px; overflow-y:auto; background:var(--c-card); border:1px solid var(--c-line); border-radius:12px; box-shadow:0 12px 32px rgba(15,23,42,.16); padding:4px; }
  .qb-pick-row { display:flex; align-items:center; gap:12px; width:100%; text-align:left; padding:8px 10px; border-radius:8px; font-size:13px; }
  .qb-pick-row.on { background:var(--c-pri-soft); }
  .qb-linked { position:absolute; right:8px; top:50%; transform:translateY(-50%); font-size:10px; font-weight:800; text-transform:uppercase; letter-spacing:.04em; padding:2px 7px; border-radius:999px; background:#dcfce7; color:#15803d; pointer-events:none; }
  .cin.font-semibold:has(~ .qb-linked) { padding-right:74px; }
  .qb-img .x { position:absolute; top:2px; right:2px; width:18px; height:18px; border-radius:6px; background:rgba(15,23,42,.7); color:#fff; font-size:11px; display:none; align-items:center; justify-content:center; }
  .qb-img:hover .x { display:flex; }
  .tpl { border:1.5px solid var(--c-line); border-radius:14px; overflow:hidden; cursor:pointer; transition:all .15s; background:var(--c-card); text-align:left; }
  .tpl:hover { border-color:#a5b4fc; transform:translateY(-2px); box-shadow:var(--sh-1); }
  .tpl.on { border-color:#6366f1; box-shadow:0 0 0 3px rgba(99,102,241,.15); }
  .tpl .cov { height:70px; background:linear-gradient(135deg,#1e1b4b,#4f46e5); display:flex; align-items:center; justify-content:center; color:#c7d2fe; }
  .tpl .cov img { width:100%; height:100%; object-fit:cover; }

  /* Live paper preview — mirrors pdf/crm-quotation.blade.php */
  .paper { background:#fff; color:#1e293b; border-radius:6px; box-shadow:0 20px 60px rgba(15,23,42,.18); overflow:hidden; font-size:11px; }
  .paper .band { background:#0f172a; color:#fff; padding:18px 22px; display:flex; justify-content:space-between; align-items:center; }
  .paper .acc { height:3px; background:#6366f1; }
  .paper .cov { height:150px; overflow:hidden; } .paper .cov img { width:100%; height:100%; object-fit:cover; }
  .paper .bd { padding:18px 22px 24px; }
  .paper .lbl { font-size:8.5px; font-weight:800; text-transform:uppercase; letter-spacing:.12em; color:#6366f1; margin-bottom:3px; }
  .paper table { width:100%; border-collapse:collapse; }
  .paper th { background:#f1f5f9; font-size:8.5px; text-transform:uppercase; letter-spacing:.08em; color:#475569; padding:6px 7px; text-align:left; border-bottom:1.5px solid #cbd5e1; }
  .paper td { padding:7px; border-bottom:1px solid #e2e8f0; vertical-align:top; }
  .paper .r { text-align:right; white-space:nowrap; }
  .paper .grand { background:#0f172a; color:#fff; font-weight:800; font-size:12.5px; }
</style>

<div class="crm" x-data="quotationBuilder()" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'quotations'])

  <div class="grid grid-cols-1 2xl:grid-cols-5 gap-5">
    {{-- ═════ Editor ═════ --}}
    <div class="2xl:col-span-3 space-y-4">
      {{-- Lead --}}
      <div class="crm-card p-5">
        <div class="csection" style="margin-top:0">1 · Customer</div>
        <template x-if="lead">
          <div class="flex items-center gap-3 p-3 rounded-2xl" style="background:var(--c-soft);border:1px solid var(--c-line)">
            <div class="cavatar" :style="'background:' + CRM.avatar(lead.customer_name)" x-text="CRM.initials(lead.customer_name)"></div>
            <div class="flex-1 min-w-0">
              <div class="font-bold" x-text="lead.customer_name"></div>
              <div class="text-[12px] cmuted" x-text="[lead.lead_code, lead.business_name, lead.contact_no, CRM.MACHINES[lead.machine_type]?.label].filter(Boolean).join(' · ')"></div>
            </div>
            <button class="cbtn sm" x-show="!id" @click="lead = null; form.lead_id = null">Change</button>
          </div>
        </template>
        <template x-if="!lead">
          <div class="relative">
            <div class="csearch"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
              <input class="cin" x-model="leadQ" @input.debounce.300ms="searchLeads()" placeholder="Search a lead by name, phone or LD-…" autofocus></div>
            <div class="absolute left-0 right-0 mt-1 crm-card p-1 z-20" x-show="leadResults.length">
              <template x-for="l in leadResults" :key="l.id">
                <button class="cfu w-full text-left" @click="pickLead(l)">
                  <div class="cavatar xs" :style="'background:' + CRM.avatar(l.customer_name)" x-text="CRM.initials(l.customer_name)"></div>
                  <div class="flex-1 text-[13px]"><b x-text="l.customer_name"></b> <span class="cmuted" x-text="'· ' + l.lead_code + ' · ' + l.contact_no"></span></div>
                </button>
              </template>
            </div>
          </div>
        </template>
      </div>

      {{-- Template --}}
      <div class="crm-card p-5" x-show="!id">
        <div class="csection" style="margin-top:0">2 · Start from a template</div>
        <div class="grid grid-cols-2 md:grid-cols-4 gap-3">
          <template x-for="t in sortedTemplates()" :key="t.id">
            <button class="tpl" :class="form.template_id === t.id && 'on'" @click="applyTemplate(t)">
              <div class="cov"><template x-if="t.cover_image_url"><img :src="t.cover_image_url"></template><span x-show="!t.cover_image_url" x-html="CRM.icon('quotation', 'w-7 h-7')"></span></div>
              <div class="p-2.5">
                <div class="text-[12.5px] font-bold truncate" x-text="t.name"></div>
                <div class="text-[11px] cmuted" x-text="(t.machine_type ? CRM.MACHINES[t.machine_type].short : 'Any') + ' · ' + (t.items?.length ?? 0) + ' items'"></div>
                <div class="text-[10.5px] font-bold mt-0.5" style="color:#4f46e5" x-show="lead && t.machine_type === lead.machine_type">★ Matches lead</div>
              </div>
            </button>
          </template>
          <button class="tpl" :class="form.template_id === null && touched && 'on'" @click="blankStart()">
            <div class="cov" style="background:var(--c-soft);color:var(--c-ink3)"><svg class="w-7 h-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg></div>
            <div class="p-2.5"><div class="text-[12.5px] font-bold">Blank</div><div class="text-[11px] cmuted">Start from scratch</div></div>
          </button>
        </div>
        <div class="chint mt-3" x-show="!templates.length">No templates yet — an admin can create predefined formats with images in CRM Settings.</div>
      </div>

      {{-- Details --}}
      <div class="crm-card p-5">
        <div class="csection" style="margin-top:0">3 · Details</div>
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
          <div class="sm:col-span-3"><label class="clbl">Title <span class="req">*</span></label><input class="cin" x-model="form.title" placeholder="e.g. Quotation for Vehicle-Mounted Machine"></div>
          <div><label class="clbl">Date</label><input type="date" class="cin" x-model="form.quotation_date"></div>
          <div><label class="clbl">Valid until</label><input type="date" class="cin" x-model="form.valid_until"></div>
          <div>
            <label class="clbl">Cover image</label>
            <div class="flex items-center gap-2">
              <label class="cbtn sm cursor-pointer"><input type="file" accept="image/*" class="hidden" @change="upload($event, r => { form.cover_image = r.path; form.cover_image_url = r.url })"><span x-text="form.cover_image ? 'Replace' : 'Upload'"></span></label>
              <button class="cbtn sm ghost cmuted" x-show="form.cover_image" @click="form.cover_image = null">Remove</button>
            </div>
          </div>
          <div class="sm:col-span-3"><label class="clbl">Introduction</label><textarea class="cin" rows="3" x-model="form.intro_text" placeholder="Thank you for your enquiry…"></textarea></div>
        </div>
      </div>

      {{-- Items --}}
      <div class="crm-card p-5">
        <div class="csection" style="margin-top:0">4 · Items</div>
        <div class="space-y-2.5">
          <template x-for="(it, i) in form.items" :key="it._k">
            <div class="qb-item">
              <label class="qb-img" title="Product image">
                <input type="file" accept="image/*" class="hidden" @change="upload($event, r => { it.image = r.path; it.image_url = r.url })">
                <template x-if="it.image_url"><img :src="it.image_url"></template>
                <svg x-show="!it.image_url" class="w-6 h-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.6"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                <span class="x" x-show="it.image_url" @click.prevent.stop="it.image = null; it.image_url = null">✕</span>
              </label>
              <div class="space-y-2 min-w-0">
                <div class="flex gap-2">
                  {{-- Pick a product: fills the name, price and its machine specifications --}}
                  <div class="relative flex-1 min-w-0" @click.outside="it._open = false">
                    <input class="cin font-semibold" x-model="it.description" placeholder="Search products, or type an item…" autocomplete="off"
                           @focus="it._open = true; it._hi = 0" @input="it._open = true; it._hi = 0; it.product_id = null"
                           @keydown.down.prevent="it._open = true; it._hi = Math.min((it._hi ?? 0) + 1, productMatches(it).length - 1)"
                           @keydown.up.prevent="it._hi = Math.max((it._hi ?? 0) - 1, 0)"
                           @keydown.enter.prevent="it._open && productMatches(it)[it._hi ?? 0] && pickProduct(it, productMatches(it)[it._hi ?? 0])"
                           @keydown.escape="it._open = false" @keydown.tab="it._open = false">
                    <template x-if="it.product_id"><span class="qb-linked" title="Filled from the product list">Product</span></template>
                    <div x-show="it._open && productMatches(it).length" x-cloak class="qb-pick">
                      <template x-for="(p, pi) in productMatches(it)" :key="p.id">
                        <button type="button" class="qb-pick-row" :class="pi === (it._hi ?? 0) && 'on'" @mouseenter="it._hi = pi" @mousedown.prevent="pickProduct(it, p)">
                          <div class="min-w-0 flex-1">
                            <div class="font-bold truncate" x-text="p.name"></div>
                            <div class="text-[11px] cmuted truncate" x-text="[p.sku || p.code, (p.specifications ?? []).length ? (p.specifications.length + ' specifications') : 'no specifications'].filter(Boolean).join(' · ')"></div>
                          </div>
                          <div class="font-extrabold tabular-nums text-[12.5px] whitespace-nowrap" x-text="CRM.money(p.selling_price)"></div>
                        </button>
                      </template>
                    </div>
                  </div>
                  <button class="cbtn icon ghost cmuted" @click="move(i, -1)" :disabled="i === 0" title="Move up">↑</button>
                  <button class="cbtn icon ghost" style="color:#dc2626" @click="form.items.splice(i, 1)" title="Remove">✕</button>
                </div>
                <textarea class="cin" :rows="Math.min(16, Math.max(2, String(it.specs || '').split('\n').length))" x-model="it.specs" placeholder="Specifications (one per line) — picked products fill this in"></textarea>
                <div class="grid grid-cols-3 gap-2 items-center">
                  <div><label class="clbl">Qty</label><input type="number" min="0.01" step="0.01" class="cin" x-model.number="it.qty"></div>
                  <div><label class="clbl">Unit price</label><input type="number" min="0" step="0.01" class="cin" x-model.number="it.unit_price"></div>
                  <div class="text-right"><label class="clbl">Amount</label><div class="font-extrabold tabular-nums text-[14px] pt-2" x-text="CRM.money(line(it))"></div></div>
                </div>
              </div>
            </div>
          </template>
        </div>
        <button class="cbtn mt-3 w-full" style="border-style:dashed" @click="addItem()">+ Add item</button>
        <div class="flex justify-end mt-4">
          <div class="w-full sm:w-72 space-y-2 text-[13px]">
            <div class="flex justify-between"><span class="cmuted">Subtotal</span><b class="tabular-nums" x-text="CRM.money(subtotal())"></b></div>
            <div class="flex justify-between items-center gap-3"><span class="cmuted">Discount</span><input type="number" min="0" step="0.01" class="cin text-right" style="width:140px;height:32px" x-model.number="form.discount"></div>
            <div class="flex justify-between text-[16px] pt-2" style="border-top:1px solid var(--c-line)"><span class="font-bold">Total</span><b class="tabular-nums" x-text="CRM.money(total())"></b></div>
          </div>
        </div>
      </div>

      {{-- Terms --}}
      <div class="crm-card p-5">
        <div class="csection" style="margin-top:0">5 · Terms</div>
        <label class="clbl">Terms &amp; conditions</label>
        <textarea class="cin" rows="5" x-model="form.terms_text"></textarea>
        <label class="clbl mt-4">Footer line</label>
        <input class="cin" x-model="form.footer_text" placeholder="Company name · phone · email (default)">
      </div>

      <div class="cerr" x-show="error" x-text="error"></div>
      <div class="flex flex-wrap justify-end gap-2 pb-4">
        <a class="cbtn" :href="lead ? BASE + '/crm/leads/' + lead.id : BASE + '/crm/quotations'">Cancel</a>
        <button class="cbtn" @click="save(false)" :disabled="saving">Save draft</button>
        <button class="cbtn wa" @click="save(true)" :disabled="saving">
          <svg fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
          <span x-text="saving ? 'Saving…' : 'Save & send on WhatsApp'"></span>
        </button>
      </div>
    </div>

    {{-- ═════ Live preview ═════ --}}
    <div class="2xl:col-span-2">
      <div class="2xl:sticky" style="top:12px">
        <div class="flex items-center justify-between mb-2">
          <div class="text-[12px] font-extrabold uppercase tracking-wider cmuted">Live preview</div>
          <a class="cbtn sm" x-show="saved" :href="saved?.share_url" target="_blank">Open PDF ↗</a>
        </div>
        <div class="paper">
          <div class="band">
            <div><div style="font-size:15px;font-weight:800;letter-spacing:.5px" x-text="(meta?.company?.name ?? '').toUpperCase()"></div><div style="font-size:9px;color:#cbd5e1" x-text="meta?.company?.phone ? 'Tel: ' + meta.company.phone : ''"></div></div>
            <div class="text-right"><div style="font-size:19px;font-weight:800;letter-spacing:3px">QUOTATION</div><div style="font-size:9.5px;color:#a5b4fc" x-text="saved?.quotation_no ?? 'QT-—'"></div></div>
          </div>
          <div class="acc"></div>
          <div class="cov" x-show="form.cover_image_url"><img :src="form.cover_image_url"></div>
          <div class="bd">
            <div class="flex justify-between gap-4">
              <div>
                <div class="lbl">Prepared for</div>
                <div style="font-size:13px;font-weight:800;color:#0f172a" x-text="lead?.customer_name ?? 'Customer name'"></div>
                <div style="color:#475569;line-height:1.6" x-text="[lead?.business_name, lead?.address, [lead?.city, lead?.district].filter(Boolean).join(', ')].filter(Boolean).join(' · ')"></div>
              </div>
              <div class="text-right" style="color:#475569;line-height:1.7;white-space:nowrap">
                <div>Date: <b style="color:#0f172a" x-text="CRM.date(form.quotation_date)"></b></div>
                <div x-show="form.valid_until">Valid until: <b style="color:#0f172a" x-text="CRM.date(form.valid_until)"></b></div>
              </div>
            </div>
            <div style="font-size:14px;font-weight:800;color:#0f172a;margin-top:14px" x-text="form.title || 'Quotation title'"></div>
            <div style="color:#475569;line-height:1.6;margin-top:4px;white-space:pre-line" x-text="form.intro_text"></div>
            <table style="margin-top:12px">
              <thead><tr><th style="width:52px"></th><th>Description</th><th class="r">Qty</th><th class="r">Amount</th></tr></thead>
              <tbody>
                <template x-for="it in form.items" :key="it._k">
                  <tr>
                    <td><template x-if="it.image_url"><img :src="it.image_url" style="width:48px;height:38px;object-fit:cover;border:1px solid #e2e8f0"></template></td>
                    <td><div style="font-weight:800;color:#0f172a" x-text="it.description || '—'"></div><div style="color:#64748b;font-size:9.5px;white-space:pre-line" x-text="it.specs"></div></td>
                    <td class="r" x-text="it.qty"></td>
                    <td class="r"><b x-text="CRM.money(line(it))"></b></td>
                  </tr>
                </template>
              </tbody>
            </table>
            <table style="width:55%;margin-left:45%;margin-top:8px">
              <tr><td>Subtotal</td><td class="r" x-text="CRM.money(subtotal())"></td></tr>
              <tr x-show="form.discount > 0"><td>Discount</td><td class="r" style="color:#dc2626" x-text="'− ' + CRM.money(form.discount)"></td></tr>
              <tr class="grand"><td>Total</td><td class="r" x-text="CRM.money(total())"></td></tr>
            </table>
            <div x-show="form.terms_text" style="margin-top:14px"><div class="lbl">Terms &amp; conditions</div><div style="color:#475569;font-size:9.5px;line-height:1.6;white-space:pre-line" x-text="form.terms_text"></div></div>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function quotationBuilder() {
  const parts = location.pathname.split('/').filter(Boolean);
  const editId = parts[parts.length - 1] === 'edit' ? parts[parts.length - 2] : null;
  const leadParam = new URLSearchParams(location.search).get('lead');
  let k = 0;
  return {
    meta: null, id: editId, lead: null, templates: [], saved: null, saving: false, error: '', touched: false,
    leadQ: '', leadResults: [], products: [],
    form: { lead_id: null, template_id: null, quotation_date: CRM.isoDate(new Date()), valid_until: '', title: '', cover_image: null, cover_image_url: null,
            intro_text: '', terms_text: '', footer_text: '', discount: 0, items: [] },

    async init() {
      this.meta = await CRM.loadMeta();
      this.templates = await apiFetch('/crm/quotation-templates').then(r => r.json());
      apiFetch('/crm/products').then(r => r.json()).then(p => this.products = p).catch(() => {});   // the item picker; typing an item still works without it
      if (this.id) {
        const q = await apiFetch('/crm/quotations/' + this.id).then(r => r.json());
        this.saved = q; this.lead = q.lead;
        Object.assign(this.form, {
          lead_id: q.lead_id, template_id: q.template_id, quotation_date: q.quotation_date, valid_until: q.valid_until ?? '', title: q.title,
          cover_image: q.cover_image, cover_image_url: q.cover_image_url, intro_text: q.intro_text ?? '', terms_text: q.terms_text ?? '',
          footer_text: q.footer_text ?? '', discount: Number(q.discount),
          items: q.items.map(i => ({ ...i, qty: Number(i.qty), unit_price: Number(i.unit_price), _k: ++k })),
        });
      } else {
        if (leadParam) this.pickLead(await apiFetch('/crm/leads/' + leadParam).then(r => r.json()));
        if (!this.form.items.length) this.addItem();
      }
      // Cover image is stored as a path; the preview needs its URL.
      this.$watch('form.cover_image', v => { if (!v) this.form.cover_image_url = null; });
    },
    sortedTemplates() { const m = this.lead?.machine_type; return [...this.templates].sort((a, b) => (b.machine_type === m) - (a.machine_type === m)); },
    async searchLeads() {
      if (this.leadQ.length < 2) { this.leadResults = []; return; }
      this.leadResults = (await apiFetch('/crm/leads?per_page=8&search=' + encodeURIComponent(this.leadQ)).then(r => r.json())).leads.data;
    },
    pickLead(l) {
      this.lead = l; this.form.lead_id = l.id; this.leadResults = []; this.leadQ = '';
      if (!this.touched) {
        const match = this.templates.find(t => t.machine_type && t.machine_type === l.machine_type);
        if (match) this.applyTemplate(match);
      }
    },
    applyTemplate(t) {
      if (this.touched && this.form.items.some(i => i.description) && this.form.template_id !== t.id && !confirm('Replace the current items with this template?')) return;
      const d = new Date(); d.setDate(d.getDate() + (t.validity_days || 14));
      Object.assign(this.form, {
        template_id: t.id, title: t.title, cover_image: t.cover_image, cover_image_url: t.cover_image_url, intro_text: t.intro_text ?? '',
        terms_text: t.terms_text ?? '', footer_text: t.footer_text ?? '', valid_until: CRM.isoDate(d),
        items: (t.items ?? []).map(i => ({ description: i.description, specs: i.specs ?? '', image: i.image, image_url: i.image_url, qty: Number(i.qty) || 1, unit_price: Number(i.unit_price) || 0, _k: ++k })),
      });
      if (!this.form.items.length) this.addItem();
      this.touched = true;
    },
    blankStart() { this.form.template_id = null; this.touched = true; if (!this.form.title) this.form.title = 'Quotation'; },
    /** Products whose name / SKU / code contain every word typed; all of them while the box is empty. */
    productMatches(it) {
      const words = String(it.description ?? '').toLowerCase().split(/\s+/).filter(Boolean);
      if (it.product_id) return [];
      return this.products.filter(p => {
        const hay = [p.name, p.sku, p.code].filter(Boolean).join(' ').toLowerCase();
        return words.every(w => hay.includes(w));
      }).slice(0, 30);
    },
    /** Fill the item from the product: name, sale price and its specifications as "Label : value" lines. */
    pickProduct(it, p) {
      const specs = (p.specifications ?? []).map(s => s.label + ' : ' + String(s.value).replace(/\s*\n\s*/g, ', ')).join('\n');
      if (it.specs?.trim() && specs && it.specs.trim() !== specs && !confirm('This item already has specifications. Replace them with the product\'s?')) {
        Object.assign(it, { description: p.name, unit_price: Number(p.selling_price) || 0, product_id: p.id, _open: false });
        return;
      }
      Object.assign(it, { description: p.name, specs: specs || it.specs, unit_price: Number(p.selling_price) || 0, product_id: p.id, _open: false });
      this.touched = true;
    },
    addItem() { this.form.items.push({ description: '', specs: '', image: null, image_url: null, qty: 1, unit_price: 0, _k: ++k }); },
    move(i, d) { const a = this.form.items; [a[i + d], a[i]] = [a[i], a[i + d]]; },
    line(it) { return Math.round((Number(it.qty) || 0) * (Number(it.unit_price) || 0) * 100) / 100; },
    subtotal() { return this.form.items.reduce((s, i) => s + this.line(i), 0); },
    total() { return Math.max(0, this.subtotal() - (Number(this.form.discount) || 0)); },
    async upload(ev, done) {
      const file = ev.target.files[0]; if (!file) return;
      const fd = new FormData(); fd.append('image', file);
      try {
        const r = await apiFetch('/crm/media', { method: 'POST', body: fd }).then(r => r.json());
        done(r);
      } catch (e) { toast(e.message, 'error'); }
      ev.target.value = '';
    },
    async save(send) {
      this.error = '';
      if (!this.form.lead_id) { this.error = 'Choose the customer (lead) first.'; return; }
      if (!this.form.title) { this.error = 'Give the quotation a title.'; return; }
      const items = this.form.items.filter(i => i.description?.trim());
      if (!items.length) { this.error = 'Add at least one item.'; return; }
      this.saving = true;
      const body = { ...this.form, valid_until: this.form.valid_until || null, discount: Number(this.form.discount) || 0,
                     items: items.map(i => ({ description: i.description, specs: i.specs || null, image: i.image || null, qty: i.qty, unit_price: i.unit_price })) };
      // Open the WhatsApp tab synchronously so the popup blocker allows it, then point it at wa.me once saved.
      const win = send ? window.open('', '_blank') : null;
      try {
        const q = await apiFetch(this.id ? '/crm/quotations/' + this.id : '/crm/quotations', { method: this.id ? 'PUT' : 'POST', body: JSON.stringify(body) }).then(r => r.json());
        this.saved = q;
        if (!this.id) { this.id = q.id; history.replaceState(null, '', BASE + '/crm/quotations/' + q.id + '/edit'); }
        if (send) {
          const msg = CRM.fill(this.meta.whatsapp.crm_wa_quotation, { name: this.lead.customer_name, company: this.meta.company.name,
            sales_person: this.lead.assignee?.name ?? this.meta.me.name, link: q.share_url, quotation_no: q.quotation_no,
            total: CRM.money(q.total), valid_until: q.valid_until ? CRM.date(q.valid_until) : '—' });
          if (win) win.location = CRM.waLink(CRM.leadWa(this.lead), msg);
          await apiFetch('/crm/quotations/' + q.id + '/mark-sent', { method: 'POST' });
          toast('Quotation ' + q.quotation_no + ' sent');
          setTimeout(() => location.href = BASE + '/crm/leads/' + this.lead.id, 600);
        } else {
          toast('Draft saved — ' + q.quotation_no);
        }
      } catch (e) { win?.close(); this.error = e.message; }
      finally { this.saving = false; }
    },
  };
}
</script>
@endpush
