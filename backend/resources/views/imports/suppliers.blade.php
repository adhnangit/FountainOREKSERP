@extends('layouts.app')
@section('title', 'Import Companies')
@section('page-title', 'Machine Imports — Companies')
@section('page-desc', 'Indian companies machines are purchased from')

@section('imp-actions')
  <button class="ibtn pri" @click="openForm()" x-show="can.manage"><span x-html="IMP.icon('plus')"></span> New company</button>
@endsection

@section('content')
@include('imports._shared')
<div class="imp" x-data="impCompanies()" x-cloak>
  @include('imports._nav', ['active' => 'companies'])

  <div class="flex flex-wrap items-center gap-2 mb-4">
    <div class="isearch flex-1" style="min-width:240px;max-width:420px">
      <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
      <input class="iin" x-model="search" placeholder="Search company, contact, city, phone…">
    </div>
    <div class="iseg">
      <button :class="filter === 'active' ? 'on' : ''" @click="filter = 'active'">Active</button>
      <button :class="filter === 'all' ? 'on' : ''" @click="filter = 'all'">All</button>
    </div>
    <div class="flex-1"></div>
    <div class="text-[12.5px] imuted" x-text="visible().length + ' compan' + (visible().length === 1 ? 'y' : 'ies')"></div>
  </div>

  <template x-if="loading"><div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3"><div class="iskel h-[170px]"></div><div class="iskel h-[170px]"></div><div class="iskel h-[170px]"></div></div></template>

  <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3" x-show="!loading">
    <template x-for="s in visible()" :key="s.id">
      <div class="icard p-5 flex flex-col" :style="s.is_active ? '' : 'opacity:.6'">
        <div class="flex items-start gap-3">
          <div class="w-12 h-12 rounded-[14px] flex items-center justify-center text-white text-[14px] font-extrabold flex-shrink-0" style="background:linear-gradient(135deg,#0b1d33,#065f46)" x-text="IMP.initials(s.name)"></div>
          <div class="flex-1 min-w-0">
            <div class="font-extrabold text-[15px] leading-tight" x-text="s.name"></div>
            <div class="text-[12px] imuted mt-0.5" x-text="[s.city, s.state, s.country].filter(Boolean).join(', ') || '—'"></div>
          </div>
          <span class="ibadge" x-show="!s.is_active" style="background:var(--i-soft);color:var(--i-ink3)">Inactive</span>
        </div>
        <div class="flex flex-col gap-1 mt-4 text-[12.5px] flex-1">
          <div x-show="s.contact_person"><span class="imuted">Contact</span> · <b x-text="s.contact_person"></b></div>
          <div x-show="s.phone"><span class="imuted">Phone</span> · <a class="font-bold hover:underline" :href="'tel:' + s.phone" x-text="s.phone"></a></div>
          <div x-show="s.whatsapp"><span class="imuted">WhatsApp</span> · <a class="font-bold hover:underline" style="color:#16a34a" :href="'https://wa.me/' + (s.whatsapp || '').replace(/\D/g, '')" target="_blank" rel="noopener" x-text="s.whatsapp"></a></div>
          <div x-show="s.email"><span class="imuted">Email</span> · <a class="font-bold hover:underline" :href="'mailto:' + s.email" x-text="s.email"></a></div>
          <div x-show="s.gst_no"><span class="imuted">GSTIN</span> · <b class="num" x-text="s.gst_no"></b></div>
        </div>
        <div class="flex items-center gap-2 mt-4 pt-3" style="border-top:1px solid var(--i-line)">
          <a class="ibadge" style="background:var(--i-acc-soft);color:var(--i-acc);text-decoration:none" :href="BASE + '/imports?supplier=' + s.id" x-text="s.orders_count + ' order' + (s.orders_count === 1 ? '' : 's')"></a>
          <div class="flex-1"></div>
          <button class="ibtn ghost sm icon" x-show="can.manage" @click="openForm(s)" title="Edit" x-html="IMP.icon('edit')"></button>
          <button class="ibtn ghost sm icon danger" x-show="can.delete" @click="remove(s)" title="Delete" x-html="IMP.icon('trash')"></button>
        </div>
      </div>
    </template>
  </div>

  <div class="icard iempty" x-show="!loading && !visible().length">
    <div class="art" x-html="IMP.icon('building', 'w-8 h-8')"></div>
    <h4 x-text="search ? 'No company matches' : 'No companies yet'"></h4>
    <p class="text-[13px]">Companies can also be added straight from a new import PO.</p>
    <button class="ibtn pri mt-4" x-show="can.manage && !search" @click="openForm()"><span x-html="IMP.icon('plus')"></span> New company</button>
  </div>

  <template x-if="form.open">
    <div>
      <div class="ibackdrop" @click="form.open = false"></div>
      <div class="imodal-wrap" @keydown.escape.window="form.open = false">
        <div class="imodal lg" @click.stop>
          <div class="imodal-hd"><div><h3 x-text="form.id ? 'Edit company' : 'New company'"></h3><p>Supplier details used on every import PO from them.</p></div><button class="ix" @click="form.open = false" x-html="IMP.icon('x', 'w-5 h-5')"></button></div>
          <div class="imodal-bd">
            <div class="isec">Company</div>
            <div class="grid sm:grid-cols-2 gap-4">
              <div class="sm:col-span-2"><label class="ilbl">Company name <span class="req">*</span></label><input class="iin" x-model="form.f.name"></div>
              <div><label class="ilbl">GSTIN</label><input class="iin num" x-model="form.f.gst_no" placeholder="24AAACX0000X1Z5"></div>
              <div><label class="ilbl">Website</label><input class="iin" x-model="form.f.website" placeholder="www.…"></div>
            </div>
            <div class="isec">Contact</div>
            <div class="grid sm:grid-cols-2 gap-4">
              <div><label class="ilbl">Contact person</label><input class="iin" x-model="form.f.contact_person"></div>
              <div><label class="ilbl">Email</label><input type="email" class="iin" x-model="form.f.email"></div>
              <div><label class="ilbl">Phone</label><input class="iin" x-model="form.f.phone" placeholder="+91 …"></div>
              <div><label class="ilbl">WhatsApp</label><input class="iin" x-model="form.f.whatsapp" placeholder="+91 …"></div>
            </div>
            <div class="isec">Address</div>
            <div class="grid sm:grid-cols-3 gap-4">
              <div><label class="ilbl">City</label><input class="iin" x-model="form.f.city" placeholder="Ahmedabad"></div>
              <div><label class="ilbl">State</label><input class="iin" x-model="form.f.state" placeholder="Gujarat"></div>
              <div><label class="ilbl">Country</label><input class="iin" x-model="form.f.country"></div>
              <div class="sm:col-span-3"><label class="ilbl">Address</label><textarea class="iin" rows="2" x-model="form.f.address"></textarea></div>
            </div>
            <div class="isec">Bank (for TT)</div>
            <textarea class="iin" rows="3" x-model="form.f.bank_details" placeholder="Beneficiary, bank, branch, account no., IFSC, SWIFT…"></textarea>
            <div class="isec">Other</div>
            <textarea class="iin" rows="2" x-model="form.f.notes" placeholder="Notes"></textarea>
            <label class="flex items-center gap-2 mt-3 text-[13px] font-semibold cursor-pointer"><input type="checkbox" x-model="form.f.is_active" class="w-4 h-4 accent-emerald-600"> Active — shown when creating a PO</label>
            <div class="ierr mt-4" x-show="form.error" x-text="form.error"></div>
          </div>
          <div class="imodal-ft"><button class="ibtn" @click="form.open = false">Cancel</button><button class="ibtn pri" @click="save()" :disabled="form.saving"><span class="ispin" x-show="form.saving"></span> Save company</button></div>
        </div>
      </div>
    </div>
  </template>
</div>
@endsection

@push('scripts')
<script>
function impCompanies() {
  const FIELDS = ['name', 'contact_person', 'phone', 'whatsapp', 'email', 'city', 'state', 'country', 'gst_no', 'website', 'address', 'bank_details', 'notes'];
  return {
    rows: [], loading: true, search: '', filter: 'active', form: { open: false }, can: { manage: false, delete: false },
    async init() {
      const [meta] = await Promise.all([apiFetch('/imports/meta').then(r => r.json()), this.load()]);
      this.can = meta.can;
    },
    async load() {
      this.loading = true;
      try { this.rows = await apiFetch('/imports/suppliers').then(r => r.json()); } finally { this.loading = false; }
    },
    visible() {
      const q = this.search.toLowerCase().trim();
      return this.rows.filter(s => (this.filter === 'all' || s.is_active)
        && (!q || [s.name, s.contact_person, s.city, s.state, s.phone, s.email].join(' ').toLowerCase().includes(q)));
    },
    openForm(s = null) {
      const f = { is_active: s ? !!s.is_active : true };
      FIELDS.forEach(k => f[k] = s?.[k] ?? (k === 'country' ? 'India' : ''));
      this.form = { open: true, id: s?.id ?? null, f, saving: false, error: '' };
    },
    async save() {
      const fm = this.form; fm.error = '';
      if (!fm.f.name.trim()) return fm.error = 'Enter the company name.';
      fm.saving = true;
      const body = { ...fm.f };
      FIELDS.forEach(k => { if (typeof body[k] === 'string' && !body[k].trim()) body[k] = null; });
      try {
        await apiFetch(fm.id ? '/imports/suppliers/' + fm.id : '/imports/suppliers', { method: fm.id ? 'PUT' : 'POST', body: JSON.stringify(body) });
        fm.open = false; toast(fm.id ? 'Company updated' : 'Company added'); this.load();
      } catch (e) { fm.error = e.message; } finally { fm.saving = false; }
    },
    async remove(s) {
      if (!confirm('Delete ' + s.name + '?' + (s.orders_count ? ' Its ' + s.orders_count + ' order(s) keep showing the name.' : ''))) return;
      await apiFetch('/imports/suppliers/' + s.id, { method: 'DELETE' }); toast('Company deleted'); this.load();
    },
  };
}
</script>
@endpush
