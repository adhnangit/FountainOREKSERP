@extends('layouts.app')
@section('title', 'CRM · Quotations')
@section('page-title', 'CRM — Quotations')
@section('page-desc', 'Quotations built from predefined templates, shared on WhatsApp')

@section('crm-actions')
  <a class="cbtn pri" href="{{ url('/crm/quotations/create') }}" x-show="meta?.can?.manage">
    <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.5"><path stroke-linecap="round" d="M12 5v14M5 12h14"/></svg> New Quotation
  </a>
@endsection

@section('content')
@include('crm._shared')
<div class="crm" x-data="crmQuotations()" x-init="init()" x-cloak>
  @include('crm._nav', ['active' => 'quotations'])

  <div class="crm-kpis mb-4">
    <template x-for="t in tiles()" :key="t.l">
      <button class="crm-kpi text-left" :style="status === t.s ? 'border-color:#818cf8;box-shadow:0 0 0 3px rgba(99,102,241,.12)' : ''" @click="status = status === t.s ? '' : t.s; reload()">
        <div class="v" x-text="t.v"></div><div class="l" x-text="t.l"></div><div class="h" x-text="t.h"></div>
      </button>
    </template>
  </div>

  <div class="crm-card overflow-hidden">
    <div class="flex flex-wrap items-center gap-2 p-3" style="border-bottom:1px solid var(--c-line)">
      <div class="csearch flex-1" style="min-width:220px;max-width:360px">
        <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M21 21l-4.35-4.35M17 10a7 7 0 11-14 0 7 7 0 0114 0z"/></svg>
        <input class="cin" x-model="search" @input.debounce.350ms="reload()" placeholder="Search quotation no, customer, title…">
      </div>
      <select class="cin" style="width:auto" x-model="status" @change="reload()">
        <option value="">All statuses</option><option value="draft">Draft</option><option value="sent">Sent</option><option value="accepted">Accepted</option><option value="rejected">Rejected</option>
      </select>
    </div>
    <div class="overflow-x-auto">
      <table class="ctable">
        <thead><tr><th>Quotation</th><th>Customer</th><th>Date</th><th>Valid until</th><th class="text-right">Total</th><th>Status</th><th></th></tr></thead>
        <tbody>
          <template x-for="q in rows" :key="q.id">
            <tr>
              <td>
                <div class="font-bold text-[13.5px]" x-text="q.title"></div>
                <div class="flex items-center gap-1.5 mt-0.5"><span class="ctag" x-text="q.quotation_no"></span><span class="text-[11.5px] cmuted" x-text="'by ' + (q.creator?.name ?? '—')"></span></div>
              </td>
              <td>
                <a class="font-semibold text-[13px] hover:underline" :href="BASE + '/crm/leads/' + q.lead_id" x-text="q.lead?.customer_name"></a>
                <div class="text-[11.5px] cmuted" x-text="q.lead?.business_name || q.lead?.lead_code"></div>
              </td>
              <td class="text-[12.5px]" x-text="CRM.date(q.quotation_date)"></td>
              <td class="text-[12.5px]">
                <span x-text="q.valid_until ? CRM.date(q.valid_until) : '—'"></span>
                <span class="cbadge ml-1" style="background:#fee2e2;color:#b91c1c;padding:1px 6px" x-show="expired(q)">Expired</span>
              </td>
              <td class="text-right font-extrabold tabular-nums" x-text="CRM.money(q.total)"></td>
              <td>
                <select class="cin" style="width:auto;height:30px;font-size:12px;font-weight:700" :style="statusStyle(q.status)" :value="q.status" @change="setStatus(q, $event.target.value)" :disabled="!meta?.can?.manage">
                  <option value="draft">Draft</option><option value="sent">Sent</option><option value="accepted">Accepted</option><option value="rejected">Rejected</option>
                </select>
              </td>
              <td class="text-right">
                <div class="flex justify-end gap-1">
                  <a class="cbtn sm icon ghost" :href="q.share_url" target="_blank" title="View PDF"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"/><path d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"/></svg></a>
                  <a class="cbtn sm icon ghost" :href="q.share_url + '?download=1'" title="Download PDF"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M4 16v2a2 2 0 002 2h12a2 2 0 002-2v-2M7 10l5 5 5-5M12 15V3"/></svg></a>
                  <a class="cbtn sm icon ghost" :href="BASE + '/crm/quotations/' + q.id + '/edit'" title="Edit" x-show="meta?.can?.manage"><span x-html="CRM.icon('note')"></span></a>
                  <button class="cbtn sm icon ghost" style="color:#dc2626" @click="remove(q)" title="Delete" x-show="meta?.can?.delete"><svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg></button>
                  <button class="cbtn wa sm" @click="send(q)" x-show="meta?.can?.manage">WhatsApp</button>
                </div>
              </td>
            </tr>
          </template>
        </tbody>
      </table>
    </div>
    <div class="cempty" x-show="!loading && !rows.length">
      <div class="art"><span x-html="CRM.icon('quotation', 'w-7 h-7')"></span></div>
      <h4>No quotations yet</h4>
      <p class="text-[13px]">Create one from a lead — pick a template and it fills itself in.</p>
    </div>
    <div class="flex items-center justify-between px-5 py-3" style="border-top:1px solid var(--c-line)" x-show="pg.total > pg.per">
      <div class="text-[12.5px] cmuted" x-text="pg.total + ' quotations'"></div>
      <div class="flex items-center gap-1">
        <button class="cbtn sm icon" :disabled="page <= 1" @click="page--; load()">‹</button>
        <span class="text-[12.5px] font-bold px-2" x-text="page + ' / ' + pg.last"></span>
        <button class="cbtn sm icon" :disabled="page >= pg.last" @click="page++; load()">›</button>
      </div>
    </div>
  </div>
</div>
@endsection

@push('scripts')
<script>
function crmQuotations() {
  return {
    meta: null, rows: [], stats: {}, loading: true, search: '', status: '', page: 1, pg: { total: 0, last: 1, per: 15 },
    async init() { this.meta = await CRM.loadMeta(); await this.load(); },
    reload() { this.page = 1; this.load(); },
    async load() {
      this.loading = true;
      const p = new URLSearchParams({ page: this.page, per_page: 15 });
      if (this.search) p.set('search', this.search);
      if (this.status) p.set('status', this.status);
      try {
        const d = await apiFetch('/crm/quotations?' + p).then(r => r.json());
        this.rows = d.quotations.data; this.stats = d.stats;
        this.pg = { total: d.quotations.total, last: d.quotations.last_page, per: d.quotations.per_page };
      } finally { this.loading = false; }
    },
    tiles() {
      const s = this.stats;
      return [
        { l: 'All quotations', v: s.total ?? 0, h: 'Click a tile to filter', s: '' },
        { l: 'Drafts', v: s.draft ?? 0, h: 'Not sent yet', s: 'draft' },
        { l: 'Sent', v: s.sent ?? 0, h: CRM.moneyShort(s.sent_value) + ' quoted', s: 'sent' },
        { l: 'Accepted', v: s.accepted ?? 0, h: CRM.moneyShort(s.accepted_value) + ' accepted', s: 'accepted' },
      ];
    },
    statusStyle(s) { return { draft: 'color:#475569', sent: 'color:#4338ca;background-color:#eef2ff', accepted: 'color:#047857;background-color:#ecfdf5', rejected: 'color:#b91c1c;background-color:#fef2f2' }[s]; },
    expired(q) { return q.valid_until && ['draft', 'sent'].includes(q.status) && new Date(q.valid_until + 'T23:59:59') < new Date(); },
    async setStatus(q, status) {
      try { await apiFetch('/crm/quotations/' + q.id + '/status', { method: 'PATCH', body: JSON.stringify({ status }) }); q.status = status; toast('Status updated'); this.load(); }
      catch (e) { toast(e.message, 'error'); }
    },
    send(q) {
      const lead = q.lead;
      const msg = CRM.fill(this.meta.whatsapp.crm_wa_quotation, { name: lead.customer_name, company: this.meta.company.name, sales_person: this.meta.me.name,
        link: q.share_url, quotation_no: q.quotation_no, total: CRM.money(q.total), valid_until: q.valid_until ? CRM.date(q.valid_until) : '—' });
      window.open(CRM.waLink(CRM.leadWa(lead), msg), '_blank');
      apiFetch('/crm/quotations/' + q.id + '/mark-sent', { method: 'POST' }).then(() => { toast('Quotation logged as sent'); this.load(); });
    },
    async remove(q) {
      if (!confirm('Delete quotation ' + q.quotation_no + '?')) return;
      await apiFetch('/crm/quotations/' + q.id, { method: 'DELETE' }); toast('Quotation deleted'); this.load();
    },
  };
}
</script>
@endpush
