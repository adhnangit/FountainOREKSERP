@extends('layouts.app')
@section('title', 'CRM · Settings')
@section('page-title', 'CRM — Settings')
@section('page-desc', 'Dropdown values, quotation templates, brochures, WhatsApp messages and team colours')

@section('content')
@include('crm._shared')
<style>
  .st-nav { display:flex; flex-direction:column; gap:2px; }
  .st-nav button { display:flex; align-items:center; gap:10px; padding:10px 12px; border-radius:11px; font-size:13px; font-weight:650; color:var(--c-ink2); border:none; background:transparent; cursor:pointer; text-align:left; }
  .st-nav button:hover { background:var(--c-soft); }
  .st-nav button.on { background:var(--c-pri-soft); color:#4338ca; }
  .dark .st-nav button.on { color:#c7d2fe; }
  .st-nav svg { width:17px; height:17px; }
  .lk-row { display:flex; align-items:center; gap:10px; padding:9px 12px; border-radius:12px; border:1px solid var(--c-line); background:var(--c-card); }
  .lk-row input[type=color] { width:28px; height:28px; border:none; border-radius:8px; padding:0; cursor:pointer; background:none; }
  .tg { width:38px; height:22px; border-radius:99px; background:#cbd5e1; position:relative; cursor:pointer; transition:background .15s; flex-shrink:0; border:none; }
  .tg::after { content:''; position:absolute; top:3px; left:3px; width:16px; height:16px; border-radius:50%; background:#fff; transition:transform .15s; box-shadow:0 1px 3px rgba(0,0,0,.2); }
  .tg.on { background:#4f46e5; } .tg.on::after { transform:translateX(16px); }
  .ph { font-family:ui-monospace,monospace; font-size:11px; padding:2px 7px; border-radius:6px; background:var(--c-soft); border:1px solid var(--c-line); cursor:pointer; }
  .ph:hover { border-color:#a5b4fc; }
</style>

<div class="crm" x-data="crmSettings()" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'settings'])

  <div class="grid grid-cols-1 lg:grid-cols-4 gap-5">
    <div class="crm-card p-2 self-start">
      <div class="st-nav">
        <template x-for="t in tabs" :key="t[0]">
          <button :class="tab === t[0] && 'on'" @click="go(t[0])"><span x-html="t[2]"></span><span x-text="t[1]"></span></button>
        </template>
      </div>
    </div>

    <div class="lg:col-span-3">
      {{-- ── Lookups ── --}}
      <template x-if="tab === 'lead_source' || tab === 'business_type'">
        <div class="crm-card">
          <div class="crm-card-hd">
            <div><div class="crm-card-title" x-text="tab === 'lead_source' ? 'Lead Sources' : 'Business Types'"></div>
              <div class="crm-card-sub" x-text="tab === 'lead_source' ? 'Where enquiries come from — Facebook, Walk-in, Pettah, Referral…' : 'Categories of customer businesses'"></div></div>
          </div>
          <div class="p-5 space-y-2">
            <template x-for="l in lookups.filter(x => x.type === tab)" :key="l.id">
              <div class="lk-row">
                <input type="color" :value="l.color" @change="updateLookup(l, { color: $event.target.value })" x-show="tab === 'lead_source'">
                <input class="cin" style="height:32px;border-color:transparent;background:transparent;font-weight:650" :value="l.name" @change="updateLookup(l, { name: $event.target.value })">
                <span class="text-[11.5px] cmuted whitespace-nowrap" x-text="l.is_active ? 'Active' : 'Hidden'"></span>
                <button class="tg" :class="l.is_active && 'on'" @click="updateLookup(l, { is_active: !l.is_active })" title="Show in dropdowns"></button>
                <button class="cbtn sm icon ghost" style="color:#dc2626" @click="deleteLookup(l)">✕</button>
              </div>
            </template>
            <form class="flex gap-2 pt-2" @submit.prevent="addLookup()">
              <input type="color" x-model="newLookup.color" class="w-10 h-[38px] rounded-lg cursor-pointer" x-show="tab === 'lead_source'">
              <input class="cin" x-model="newLookup.name" :placeholder="tab === 'lead_source' ? 'New source, e.g. TikTok' : 'New business type'">
              <button class="cbtn pri">Add</button>
            </form>
          </div>
        </div>
      </template>

      {{-- ── Templates ── --}}
      <template x-if="tab === 'templates'">
        <div class="space-y-4">
          <div class="crm-card" x-show="!tpl">
            <div class="crm-card-hd">
              <div><div class="crm-card-title">Quotation Templates</div><div class="crm-card-sub">Predefined formats with images — reps pick one and the quotation fills itself in</div></div>
              <button class="cbtn pri" @click="editTpl()">+ New template</button>
            </div>
            <div class="p-5 grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
              <template x-for="t in templates" :key="t.id">
                <div class="rounded-2xl overflow-hidden" style="border:1px solid var(--c-line)">
                  <div style="height:110px;background:linear-gradient(135deg,#1e1b4b,#4f46e5)" class="flex items-center justify-center">
                    <template x-if="t.cover_image_url"><img :src="t.cover_image_url" class="w-full h-full object-cover"></template>
                    <span x-show="!t.cover_image_url" style="color:#c7d2fe" x-html="CRM.icon('quotation', 'w-9 h-9')"></span>
                  </div>
                  <div class="p-3.5">
                    <div class="flex items-center gap-2"><span class="font-bold truncate flex-1" x-text="t.name"></span><span class="cbadge" style="background:var(--c-soft);color:var(--c-ink3)" x-show="!t.is_active">Hidden</span></div>
                    <div class="text-[12px] cmuted" x-text="(t.machine_type ? CRM.MACHINES[t.machine_type].label : 'Any machine') + ' · ' + (t.items?.length ?? 0) + ' items · valid ' + t.validity_days + ' days'"></div>
                    <div class="flex gap-1.5 mt-3"><button class="cbtn sm flex-1" @click="editTpl(t)">Edit</button><button class="cbtn sm" @click="dupTpl(t)">Duplicate</button><button class="cbtn sm icon" style="color:#dc2626" @click="deleteTpl(t)">✕</button></div>
                  </div>
                </div>
              </template>
              <div x-show="!templates.length" class="cempty md:col-span-2 xl:col-span-3">
                <div class="art"><span x-html="CRM.icon('quotation', 'w-7 h-7')"></span></div>
                <h4>No templates yet</h4><p class="text-[13px]">Create one for Vehicle models and one for Shop models.</p>
              </div>
            </div>
          </div>

          {{-- Template editor --}}
          <template x-if="tpl">
            <div class="crm-card">
              <div class="crm-card-hd">
                <div class="crm-card-title" x-text="tpl.id ? 'Edit Template' : 'New Template'"></div>
                <div class="flex gap-2"><button class="cbtn" @click="tpl = null">Cancel</button><button class="cbtn pri" @click="saveTpl()" :disabled="saving" x-text="saving ? 'Saving…' : 'Save template'"></button></div>
              </div>
              <div class="p-5 space-y-4">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                  <div><label class="clbl">Template name <span class="req">*</span></label><input class="cin" x-model="tpl.name" placeholder="Vehicle Model — Standard"></div>
                  <div><label class="clbl">For machine type</label>
                    <select class="cin" x-model="tpl.machine_type"><option value="">Any</option><option value="vehicle">Vehicle model</option><option value="shop">Shop model</option></select></div>
                  <div><label class="clbl">Validity (days)</label><input type="number" min="1" class="cin" x-model.number="tpl.validity_days"></div>
                  <div class="md:col-span-2"><label class="clbl">Quotation title <span class="req">*</span></label><input class="cin" x-model="tpl.title" placeholder="Quotation for Vehicle-Mounted Machine"></div>
                  <div class="flex items-end gap-3"><button type="button" class="tg" :class="tpl.is_active && 'on'" @click="tpl.is_active = !tpl.is_active"></button><span class="text-[13px] font-semibold pb-0.5">Active</span></div>
                </div>
                <div>
                  <label class="clbl">Cover image</label>
                  <label class="block rounded-2xl overflow-hidden cursor-pointer relative" style="height:160px;border:1.5px dashed var(--c-line);background:var(--c-soft)">
                    <input type="file" accept="image/*" class="hidden" @change="upload($event, r => { tpl.cover_image = r.path; tpl.cover_image_url = r.url })">
                    <template x-if="tpl.cover_image_url"><img :src="tpl.cover_image_url" class="w-full h-full object-cover"></template>
                    <div x-show="!tpl.cover_image_url" class="absolute inset-0 flex flex-col items-center justify-center cmuted text-[13px] font-semibold gap-1">
                      <svg class="w-8 h-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                      Upload a hero photo of the machine (shown across the top of the PDF)
                    </div>
                  </label>
                  <button class="text-[12px] font-semibold mt-1.5" style="color:#dc2626" x-show="tpl.cover_image" @click="tpl.cover_image = null; tpl.cover_image_url = null">Remove image</button>
                </div>
                <div><label class="clbl">Introduction</label><textarea class="cin" rows="3" x-model="tpl.intro_text" placeholder="Thank you for your interest in our machines. We are pleased to quote as follows…"></textarea></div>

                <div>
                  <label class="clbl">Default items</label>
                  <div class="space-y-2">
                    <template x-for="(it, i) in tpl.items" :key="it._k">
                      <div class="flex gap-3 p-3 rounded-2xl" style="border:1px solid var(--c-line)">
                        <label class="w-20 h-16 rounded-xl overflow-hidden flex items-center justify-center cursor-pointer flex-shrink-0" style="border:1.5px dashed var(--c-line);background:var(--c-soft)">
                          <input type="file" accept="image/*" class="hidden" @change="upload($event, r => { it.image = r.path; it.image_url = r.url })">
                          <template x-if="it.image_url"><img :src="it.image_url" class="w-full h-full object-cover"></template>
                          <span x-show="!it.image_url" class="text-[10.5px] font-bold cmuted text-center">+ Image</span>
                        </label>
                        <div class="flex-1 space-y-2">
                          <input class="cin font-semibold" x-model="it.description" placeholder="Description">
                          <textarea class="cin" rows="2" x-model="it.specs" placeholder="Specifications (one per line)"></textarea>
                          <div class="flex gap-2">
                            <input type="number" min="0" step="0.01" class="cin" style="width:90px" x-model.number="it.qty" placeholder="Qty">
                            <input type="number" min="0" step="0.01" class="cin" x-model.number="it.unit_price" placeholder="Unit price">
                            <button class="cbtn icon ghost" style="color:#dc2626" @click="tpl.items.splice(i, 1)">✕</button>
                          </div>
                        </div>
                      </div>
                    </template>
                  </div>
                  <button class="cbtn w-full mt-2" style="border-style:dashed" @click="tpl.items.push({ description: '', specs: '', qty: 1, unit_price: 0, image: null, image_url: null, _k: Math.random() })">+ Add item</button>
                </div>
                <div><label class="clbl">Terms &amp; conditions</label><textarea class="cin" rows="6" x-model="tpl.terms_text"></textarea></div>
                <div><label class="clbl">Footer line</label><input class="cin" x-model="tpl.footer_text" placeholder="Leave empty to use company name · phone · email"></div>
                <div class="cerr" x-show="error" x-text="error"></div>
              </div>
            </div>
          </template>
        </div>
      </template>

      {{-- ── Brochures ── --}}
      <template x-if="tab === 'brochures'">
        <div class="crm-card">
          <div class="crm-card-hd"><div><div class="crm-card-title">Brochures</div><div class="crm-card-sub">PDF or image brochures reps can send on WhatsApp in one tap</div></div></div>
          <div class="p-5 space-y-2">
            <template x-for="b in brochures" :key="b.id">
              <div class="lk-row">
                <div class="cfu-ic" style="background:#cffafe;color:#0891b2" x-html="CRM.icon('brochure')"></div>
                <div class="flex-1 min-w-0">
                  <input class="cin" style="height:30px;border-color:transparent;background:transparent;font-weight:700;padding-left:0" :value="b.name" @change="updateBrochure(b, { name: $event.target.value })">
                  <div class="text-[11.5px] cmuted" x-text="b.file_name + ' · ' + (b.size / 1048576).toFixed(1) + ' MB'"></div>
                </div>
                <select class="cin" style="width:auto;height:32px" :value="b.machine_type ?? ''" @change="updateBrochure(b, { machine_type: $event.target.value || null })">
                  <option value="">All machines</option><option value="vehicle">Vehicle model</option><option value="shop">Shop model</option>
                </select>
                <a class="cbtn sm ghost" :href="b.file_url" target="_blank">Open</a>
                <button class="tg" :class="b.is_active && 'on'" @click="updateBrochure(b, { is_active: !b.is_active })"></button>
                <button class="cbtn sm icon ghost" style="color:#dc2626" @click="deleteBrochure(b)">✕</button>
              </div>
            </template>
            <form class="rounded-2xl p-4 mt-3 grid grid-cols-1 md:grid-cols-4 gap-3 items-end" style="background:var(--c-soft);border:1.5px dashed var(--c-line)" @submit.prevent="addBrochure()">
              <div class="md:col-span-2"><label class="clbl">Name</label><input class="cin" x-model="newBro.name" placeholder="e.g. Vehicle Model Brochure 2027" required></div>
              <div><label class="clbl">Machine</label><select class="cin" x-model="newBro.machine_type"><option value="">All</option><option value="vehicle">Vehicle</option><option value="shop">Shop</option></select></div>
              <div><label class="clbl">File (PDF / image, ≤20 MB)</label><input type="file" accept=".pdf,image/*" class="text-[12px]" x-ref="broFile" required></div>
              <div class="md:col-span-4 flex justify-end"><button class="cbtn pri" :disabled="saving" x-text="saving ? 'Uploading…' : 'Upload brochure'"></button></div>
            </form>
          </div>
        </div>
      </template>

      {{-- ── WhatsApp ── --}}
      <template x-if="tab === 'whatsapp'">
        <div class="crm-card">
          <div class="crm-card-hd">
            <div><div class="crm-card-title">WhatsApp Messages</div><div class="crm-card-sub">Pre-filled text when a rep taps a WhatsApp button — they can still edit before sending</div></div>
            <button class="cbtn pri" @click="saveWa()" :disabled="saving">Save</button>
          </div>
          <div class="p-5 space-y-5">
            <div class="rounded-xl p-4" style="background:var(--c-soft)">
              <label class="clbl">Customer link address</label>
              <input class="cin" x-model="wa.crm_public_link_base" placeholder="https://oreksglobal.com">
              <div class="text-[12px] cmuted mt-1.5 leading-relaxed">
                Quotation and brochure links sent to customers use this address, e.g.
                <b x-text="(wa.crm_public_link_base || '{{ rtrim(url('/'), '/') }}').replace(/\/+$/, '') + '/q/K7P2QXMA'"></b>.
                Leave blank to use this system's own address. The website must forward <b>/q/</b> and <b>/b/</b> links to this system (a one-line rule in its .htaccess file).
              </div>
            </div>
            <template x-for="m in waFields" :key="m[0]">
              <div>
                <label class="clbl" x-text="m[1]"></label>
                <textarea class="cin" rows="6" x-model="wa[m[0]]" :id="'wa-' + m[0]"></textarea>
                <div class="flex flex-wrap gap-1.5 mt-2 items-center">
                  <span class="text-[11.5px] cmuted">Insert:</span>
                  <template x-for="p in m[2]" :key="p"><button type="button" class="ph" @click="insertPh(m[0], p)" x-text="'{' + p + '}'"></button></template>
                </div>
              </div>
            </template>
          </div>
        </div>
      </template>

      {{-- ── Team colours ── --}}
      <template x-if="tab === 'colors'">
        <div class="crm-card">
          <div class="crm-card-hd">
            <div><div class="crm-card-title">Sales Team</div><div class="crm-card-sub">Tick who is a sales person — only they can be assigned leads and appear in the sales-team filters. Each gets their own colour across leads, the board, the calendar and the dashboard.</div></div>
            <div class="flex gap-2"><button class="cbtn" @click="autoColors()">Auto-assign colours</button><button class="cbtn pri" @click="saveColors()" :disabled="saving">Save</button></div>
          </div>
          <div class="px-5 pt-4 text-[12.5px] cmuted" x-text="members.length + ' of ' + (meta?.staff ?? []).length + ' users in the sales team'"></div>
          <div class="p-5 grid grid-cols-1 md:grid-cols-2 gap-2">
            <template x-for="u in meta?.staff ?? []" :key="u.id">
              <div class="lk-row" :style="isMember(u.id) ? {} : { opacity: .55 }">
                <input type="checkbox" class="w-4 h-4 accent-indigo-600" :checked="isMember(u.id)" @change="toggleMember(u.id)">
                <div class="cavatar" :style="{ background: isMember(u.id) ? colors[u.id] : '#cbd5e1' }" x-text="CRM.initials(u.name)"></div>
                <span class="flex-1 font-semibold text-[13.5px] cursor-pointer select-none" x-text="u.name" @click="toggleMember(u.id)"></span>
                <template x-if="isMember(u.id)">
                  <span class="flex items-center gap-2">
                    <span class="text-[11px] font-bold" style="color:#dc2626" x-show="dupColor(u.id)">Same as another</span>
                    <input type="color" x-model="colors[u.id]">
                  </span>
                </template>
                <span class="text-[11px] cmuted" x-show="!isMember(u.id)">Not a sales person</span>
              </div>
            </template>
          </div>
        </div>
      </template>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function crmSettings() {
  const svg = p => `<svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="${p}"/></svg>`;
  return {
    meta: null, tab: (location.hash || '#lead_source').slice(1), saving: false, error: '',
    lookups: [], templates: [], brochures: [], wa: {}, colors: {}, members: [], tpl: null,
    newLookup: { name: '', color: '#6366f1' }, newBro: { name: '', machine_type: '' },
    tabs: [
      ['lead_source', 'Lead Sources', svg('M11 3.055A9.001 9.001 0 1020.945 13H11V3.055z M20.488 9H15V3.512A9.025 9.025 0 0120.488 9z')],
      ['business_type', 'Business Types', svg('M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4')],
      ['templates', 'Quotation Templates', svg('M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z')],
      ['brochures', 'Brochures', svg('M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253')],
      ['whatsapp', 'WhatsApp Messages', svg('M8 12h.01M12 12h.01M16 12h.01M21 12c0 4.418-4.03 8-9 8a9.86 9.86 0 01-4.255-.949L3 20l1.395-3.72C3.512 15.042 3 13.574 3 12c0-4.418 4.03-8 9-8s9 3.582 9 8z')],
      ['colors', 'Sales Team', svg('M7 21a4 4 0 01-4-4V5a2 2 0 012-2h4a2 2 0 012 2v12a4 4 0 01-4 4zm0 0h12a2 2 0 002-2v-4a2 2 0 00-2-2h-2.343M11 7.343l1.657-1.657a2 2 0 012.828 0l2.829 2.829a2 2 0 010 2.828l-8.486 8.485M7 17h.01')],
    ],
    waFields: [
      ['crm_wa_brochure', 'Brochure message', ['name', 'company', 'sales_person', 'link']],
      ['crm_wa_quotation', 'Quotation message', ['name', 'company', 'sales_person', 'link', 'quotation_no', 'total', 'valid_until']],
      ['crm_wa_followup', 'Follow-up message', ['name', 'company', 'sales_person']],
    ],
    async init() {
      this.meta = await CRM.loadMeta(true);
      this.wa = { ...this.meta.whatsapp };
      (this.meta.staff ?? []).forEach(u => this.colors[u.id] = u.color);
      this.members = (this.meta.staff ?? []).filter(u => u.in_team).map(u => u.id);
      await Promise.all([this.loadLookups(), this.loadTemplates(), this.loadBrochures()]);
    },
    go(t) { this.tab = t; this.tpl = null; history.replaceState(null, '', '#' + t); },

    async loadLookups() { this.lookups = await apiFetch('/crm/settings/lookups').then(r => r.json()); },
    async addLookup() {
      if (!this.newLookup.name.trim()) return;
      try { await apiFetch('/crm/settings/lookups', { method: 'POST', body: JSON.stringify({ type: this.tab, ...this.newLookup }) }); this.newLookup.name = ''; toast('Added'); this.loadLookups(); }
      catch (e) { toast(e.message, 'error'); }
    },
    async updateLookup(l, patch) {
      try { await apiFetch('/crm/settings/lookups/' + l.id, { method: 'PUT', body: JSON.stringify(patch) }); Object.assign(l, patch); toast('Saved'); }
      catch (e) { toast(e.message, 'error'); this.loadLookups(); }
    },
    async deleteLookup(l) {
      if (!confirm(`Delete "${l.name}"? Existing leads keep the value; it just won't be offered for new ones.`)) return;
      await apiFetch('/crm/settings/lookups/' + l.id, { method: 'DELETE' }); this.loadLookups();
    },

    async loadTemplates() { this.templates = await apiFetch('/crm/quotation-templates?include_inactive=1').then(r => r.json()); },
    editTpl(t = null) {
      this.error = '';
      this.tpl = t ? JSON.parse(JSON.stringify({ ...t, machine_type: t.machine_type ?? '', items: (t.items ?? []).map(i => ({ ...i, _k: Math.random() })) }))
        : { name: '', machine_type: '', title: '', cover_image: null, cover_image_url: null, intro_text: '', validity_days: 14, is_active: true,
            terms_text: '• Prices are valid for the period stated above.\n• 50% advance payment with order, balance on delivery.\n• Delivery within 14 working days of confirmation.\n• Warranty: 1 year on manufacturing defects.',
            footer_text: '', items: [{ description: '', specs: '', qty: 1, unit_price: 0, image: null, image_url: null, _k: Math.random() }] };
    },
    dupTpl(t) { this.editTpl(t); this.tpl.id = null; this.tpl.name += ' (copy)'; },
    async saveTpl() {
      const t = this.tpl; this.error = '';
      if (!t.name || !t.title) { this.error = 'Name and title are required.'; return; }
      this.saving = true;
      const body = { ...t, machine_type: t.machine_type || null, items: t.items.filter(i => i.description?.trim()).map(({ _k, image_url, ...i }) => i) };
      try {
        await apiFetch(t.id ? '/crm/quotation-templates/' + t.id : '/crm/quotation-templates', { method: t.id ? 'PUT' : 'POST', body: JSON.stringify(body) });
        toast('Template saved'); this.tpl = null; this.loadTemplates();
      } catch (e) { this.error = e.message; } finally { this.saving = false; }
    },
    async deleteTpl(t) {
      if (!confirm(`Delete template "${t.name}"? Quotations already made from it are not affected.`)) return;
      await apiFetch('/crm/quotation-templates/' + t.id, { method: 'DELETE' }); this.loadTemplates();
    },
    async upload(ev, done) {
      const f = ev.target.files[0]; if (!f) return;
      const fd = new FormData(); fd.append('image', f);
      try { done(await apiFetch('/crm/settings/media', { method: 'POST', body: fd }).then(r => r.json())); }
      catch (e) { toast(e.message, 'error'); }
      ev.target.value = '';
    },

    async loadBrochures() { this.brochures = await apiFetch('/crm/settings/brochures').then(r => r.json()); },
    async addBrochure() {
      const file = this.$refs.broFile?.files[0]; if (!file) return;
      const fd = new FormData(); fd.append('name', this.newBro.name); fd.append('file', file);
      if (this.newBro.machine_type) fd.append('machine_type', this.newBro.machine_type);
      this.saving = true;
      try { await apiFetch('/crm/settings/brochures', { method: 'POST', body: fd }); toast('Brochure uploaded'); this.newBro = { name: '', machine_type: '' }; this.$refs.broFile.value = ''; this.loadBrochures(); }
      catch (e) { toast(e.message, 'error'); } finally { this.saving = false; }
    },
    async updateBrochure(b, patch) {
      await apiFetch('/crm/settings/brochures/' + b.id, { method: 'PUT', body: JSON.stringify(patch) }); Object.assign(b, patch); toast('Saved');
    },
    async deleteBrochure(b) {
      if (!confirm(`Delete "${b.name}"? Links already sent to customers will stop working.`)) return;
      await apiFetch('/crm/settings/brochures/' + b.id, { method: 'DELETE' }); this.loadBrochures();
    },

    insertPh(key, p) {
      const el = document.getElementById('wa-' + key); const pos = el?.selectionStart ?? this.wa[key].length;
      this.wa[key] = this.wa[key].slice(0, pos) + '{' + p + '}' + this.wa[key].slice(pos);
    },
    async saveWa() {
      this.saving = true;
      try { await apiFetch('/crm/settings/whatsapp', { method: 'PUT', body: JSON.stringify(this.wa) }); toast('WhatsApp messages saved'); }
      catch (e) { toast(e.message, 'error'); } finally { this.saving = false; }
    },

    isMember(id) { return this.members.includes(id); },
    toggleMember(id) { this.members = this.isMember(id) ? this.members.filter(m => m !== id) : [...this.members, id]; },
    autoColors() {
      (this.meta.staff ?? []).filter(u => this.isMember(u.id))
        .forEach((u, i) => this.colors[u.id] = CRM.REP_PALETTE[i % CRM.REP_PALETTE.length]);
    },
    // Only sales people's colours need to differ from each other.
    dupColor(id) { return this.members.some(m => m != id && this.colors[m]?.toLowerCase() === this.colors[id]?.toLowerCase()); },
    async saveColors() {
      this.saving = true;
      try {
        await apiFetch('/crm/settings/rep-colors', { method: 'PUT', body: JSON.stringify({ colors: this.colors, members: this.members }) });
        toast('Sales team saved');
        this.meta = await CRM.loadMeta(true);
      } catch (e) { toast(e.message, 'error'); } finally { this.saving = false; }
    },
  };
}
</script>
@endpush
