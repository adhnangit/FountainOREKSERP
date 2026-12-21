{{-- Lead create/edit drawer. Requires crmLeadFormMixin() + `meta` in the page scope. --}}
<template x-teleport="body">
<div x-show="lf.open" x-cloak class="crm" @keydown.escape.window="lf.open = false">
  <div class="cbackdrop" x-show="lf.open" x-transition:enter="t-fade-enter" x-transition:enter-start="t-fade-from" @click="lf.open = false"></div>
  <div class="cdrawer" x-show="lf.open" x-transition:enter="t-slide-enter" x-transition:enter-start="t-slide-from">
    <div class="cdrawer-hd">
      <div class="flex items-center gap-3">
        <div class="cavatar" style="background:linear-gradient(135deg,#4f46e5,#7c3aed);width:40px;height:40px;border-radius:12px">
          <svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"/></svg>
        </div>
        <div>
          <div class="text-[16px] font-extrabold tracking-tight" x-text="lf.id ? 'Edit Lead' : 'New Lead'"></div>
          <div class="text-[12px] cmuted" x-text="lf.id ? 'Update customer details and interest' : 'Capture a new enquiry in under a minute'"></div>
        </div>
      </div>
      <button class="cx" @click="lf.open = false"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg></button>
    </div>

    <form class="cdrawer-bd" @submit.prevent="saveLead()" id="crm-lead-form">
      <div class="csection">Customer details</div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="clbl">Customer Name <span class="req">*</span></label>
          <input class="cin" x-model="lf.data.customer_name" placeholder="e.g. Nimal Perera" required>
        </div>
        <div>
          <label class="clbl">Business / Shop Name</label>
          <input class="cin" x-model="lf.data.business_name" placeholder="e.g. Perera Stores">
        </div>
        <div>
          <label class="clbl">Contact No <span class="req">*</span></label>
          <input class="cin" x-model="lf.data.contact_no" @change="checkDup()" inputmode="tel" placeholder="07X XXX XXXX" required>
        </div>
        <div>
          <label class="clbl flex items-center justify-between">
            <span>WhatsApp Number</span>
            <label class="flex items-center gap-1.5 font-semibold normal-case cursor-pointer" style="letter-spacing:0">
              <input type="checkbox" x-model="lf.data.sameWa" class="rounded"> <span class="text-[11px] cmuted">Same as contact</span>
            </label>
          </label>
          <input class="cin" x-model="lf.data.whatsapp_no" x-show="!lf.data.sameWa" @change="checkDup()" inputmode="tel" placeholder="07X XXX XXXX">
          <div x-show="lf.data.sameWa" class="cin flex items-center gap-2 cmuted" style="background:var(--c-soft)">
            <svg class="w-4 h-4" style="color:#16a34a" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2a10 10 0 00-8.6 15.1L2 22l5-1.3A10 10 0 1012 2z"/></svg>
            <span x-text="lf.data.contact_no || 'Uses the contact number'"></span>
          </div>
        </div>
      </div>

      {{-- Duplicate warning --}}
      <div class="cwarn mt-3" x-show="lf.dups.length" x-cloak>
        <div class="font-bold mb-1">⚠ This number already exists in the CRM</div>
        <template x-for="m in lf.dups" :key="m.id">
          <div class="flex items-center gap-2 mt-1">
            <span class="ctag" x-text="m.lead_code"></span>
            <span class="font-semibold" x-text="m.customer_name"></span>
            <span class="cbadge" :style="CRM.badge(CRM.stage(m.stage))" x-text="CRM.stage(m.stage).label"></span>
            <span class="text-[11.5px]" x-text="m.assignee ? '· ' + m.assignee : ''"></span>
            <a x-show="m.can_open" :href="BASE + '/crm/leads/' + m.id" target="_blank" class="ml-auto underline font-semibold">Open</a>
          </div>
        </template>
      </div>

      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div>
          <label class="clbl">District</label>
          <select class="cin" x-model="lf.data.district" @change="lf.data.city = ''">
            <option value="">Select district…</option>
            <template x-for="d in meta?.districts ?? []" :key="d.name"><option :value="d.name" x-text="d.name" :selected="d.name === lf.data.district"></option></template>
          </select>
        </div>
        <div>
          <label class="clbl">City / Area</label>
          <input class="cin" x-model="lf.data.city" list="crm-cities" placeholder="Type or pick a city">
          <datalist id="crm-cities"><template x-for="c in leadCities()" :key="c"><option :value="c"></option></template></datalist>
        </div>
        <div class="sm:col-span-2">
          <label class="clbl">Address</label>
          <textarea class="cin" rows="2" x-model="lf.data.address" placeholder="Street, landmark…"></textarea>
        </div>
        <div>
          <label class="clbl">Business Type</label>
          <select class="cin" x-model="lf.data.business_type">
            <option value="">Select…</option>
            <template x-for="b in meta?.business_types ?? []" :key="b.id"><option :value="b.name" x-text="b.name" :selected="b.name === lf.data.business_type"></option></template>
          </select>
        </div>
        <div>
          <label class="clbl">Date</label>
          <input type="date" class="cin" x-model="lf.data.lead_date" required>
        </div>
      </div>

      <div class="csection">Lead source</div>
      <div class="cchips">
        <template x-for="s in meta?.lead_sources ?? []" :key="s.id">
          <button type="button" class="cchip" :class="lf.data.lead_source === s.name && 'on'"
                  :style="lf.data.lead_source === s.name ? `color:${s.color};background:${s.color}12` : ''"
                  @click="lf.data.lead_source = lf.data.lead_source === s.name ? '' : s.name">
            <span class="dot" :style="'background:' + s.color"></span><span x-text="s.name"></span>
          </button>
        </template>
      </div>
      <div class="mt-3" x-show="lf.data.lead_source">
        <input class="cin" x-model="lf.data.source_detail"
               :placeholder="/referr/i.test(lf.data.lead_source) ? 'Referred by (name / phone)…' : /other/i.test(lf.data.lead_source) ? 'Which place?…' : 'Source details (campaign, location…) — optional'">
      </div>

      <div class="csection">Interest</div>
      <label class="clbl">Machine Type</label>
      <div class="cseg">
        <template x-for="(m, key) in CRM.MACHINES" :key="key">
          <button type="button" :class="lf.data.machine_type === key && 'on'" @click="lf.data.machine_type = lf.data.machine_type === key ? '' : key">
            <span x-html="CRM.machineIcon(key, 'w-5 h-5')"></span><span x-text="m.label"></span>
          </button>
        </template>
      </div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 mt-4">
        <div>
          <label class="clbl">Interested Model / Notes</label>
          <input class="cin" x-model="lf.data.interested_model" placeholder="Model, capacity, colour…">
        </div>
        <div>
          <label class="clbl">Expected Deal Value (Rs.)</label>
          <input type="number" min="0" step="0.01" class="cin" x-model="lf.data.expected_value" placeholder="0.00">
        </div>
      </div>
      <label class="clbl mt-4">Lead Temperature</label>
      <div class="cseg">
        <template x-for="(t, key) in CRM.TEMPS" :key="key">
          <button type="button" :class="lf.data.temperature === key && 'on'" @click="lf.data.temperature = key"><span x-text="t.emoji"></span><span x-text="t.label"></span></button>
        </template>
      </div>

      <div class="csection">Ownership</div>
      <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
          <label class="clbl">Assigned Sales Person</label>
          <select class="cin" x-model="lf.data.assigned_to" :disabled="!meta?.can?.view_all && !lf.id">
            <option value="">Unassigned</option>
            <template x-for="u in (meta?.users ?? []).filter(u => u.in_team || String(u.id) === String(lf.data.assigned_to))" :key="u.id"><option :value="u.id" x-text="u.name" :selected="String(u.id) === String(lf.data.assigned_to)"></option></template>
          </select>
          <div class="chint" x-show="!meta?.can?.view_all && !lf.id">New leads you create are assigned to you.</div>
        </div>
        <div class="sm:col-span-2">
          <label class="clbl">Remarks</label>
          <textarea class="cin" rows="3" x-model="lf.data.remarks" placeholder="Anything the team should know…"></textarea>
        </div>
      </div>

      {{-- First follow-up (create only) --}}
      <template x-if="!lf.id">
        <div>
          <div class="csection">First follow-up</div>
          <label class="flex items-center gap-2 text-[13px] font-semibold cursor-pointer mb-3">
            <input type="checkbox" x-model="lf.withFollowup" class="rounded"> Schedule a follow-up now <span class="cmuted font-normal">(you'll get a reminder on the day)</span>
          </label>
          <div x-show="lf.withFollowup" class="grid grid-cols-1 sm:grid-cols-2 gap-4 p-4 rounded-2xl" style="background:var(--c-soft);border:1px dashed var(--c-line)">
            <div class="sm:col-span-2">
              <div class="cseg" style="grid-auto-columns:minmax(0,1fr)">
                <template x-for="t in ['call','whatsapp','meeting','visit']" :key="t">
                  <button type="button" :class="lf.fu.type === t && 'on'" @click="lf.fu.type = t"><span x-html="CRM.icon(t)"></span><span x-text="CRM.type(t).label"></span></button>
                </template>
              </div>
            </div>
            <div>
              <label class="clbl">When</label>
              <input type="datetime-local" class="cin" x-model="lf.fu.scheduled_at">
              <div class="flex gap-1.5 mt-2">
                <button type="button" class="cbtn sm" @click="lf.fu.scheduled_at = CRM.suggestAt(0, new Date().getHours() + 2)">Later today</button>
                <button type="button" class="cbtn sm" @click="lf.fu.scheduled_at = CRM.suggestAt(1)">Tomorrow</button>
                <button type="button" class="cbtn sm" @click="lf.fu.scheduled_at = CRM.suggestAt(3)">+3 days</button>
              </div>
            </div>
            <div>
              <label class="clbl">Note</label>
              <textarea class="cin" rows="3" x-model="lf.fu.notes" placeholder="What to discuss…"></textarea>
            </div>
          </div>
        </div>
      </template>

      <div class="cerr mt-5" x-show="lf.error" x-text="lf.error"></div>
    </form>

    <div class="cdrawer-ft">
      <button type="button" class="cbtn" @click="lf.open = false">Cancel</button>
      <button type="submit" form="crm-lead-form" class="cbtn pri" :disabled="lf.saving">
        <svg x-show="!lf.saving" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
        <span x-text="lf.saving ? 'Saving…' : (lf.id ? 'Save Changes' : 'Create Lead')"></span>
      </button>
    </div>
  </div>
</div>
</template>
