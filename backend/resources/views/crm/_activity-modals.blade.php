{{-- Schedule / log follow-up + complete-with-outcome dialogs. Requires crmActivityMixin() + `meta`. --}}
<template x-teleport="body">
<div class="crm">
  {{-- ── Schedule / edit / log / note ── --}}
  <div x-show="sf.open" x-cloak @keydown.escape.window="sf.open = false">
    <div class="cbackdrop" x-transition:enter="t-fade-enter" x-transition:enter-start="t-fade-from" @click="sf.open = false"></div>
    <div class="cmodal-wrap" @click.self="sf.open = false">
      <form class="cmodal" x-show="sf.open" x-transition:enter="t-pop-enter" x-transition:enter-start="t-pop-from" @submit.prevent="saveSchedule()">
        <div class="cmodal-hd">
          <div>
            <div class="text-[16px] font-extrabold tracking-tight"
                 x-text="{ schedule: 'Schedule Follow-up', edit: 'Edit Follow-up', log: 'Log an Interaction', note: 'Add a Note' }[sf.mode]"></div>
            <div class="text-[12.5px] cmuted mt-0.5" x-show="sf.lead">
              <span x-text="sf.lead?.customer_name"></span><span x-show="sf.lead?.business_name" x-text="' · ' + sf.lead?.business_name"></span>
            </div>
          </div>
          <button type="button" class="cx" @click="sf.open = false"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="cmodal-bd space-y-4">
          <template x-if="sf.mode !== 'note'">
            <div>
              <label class="clbl">Type</label>
              <div class="grid grid-cols-3 gap-2">
                <template x-for="t in CRM.SCHEDULE_TYPES" :key="t">
                  <button type="button" class="flex flex-col items-center gap-1.5 py-2.5 rounded-xl border-[1.5px] text-[12px] font-bold transition"
                          :style="sf.data.type === t ? `border-color:${CRM.type(t).color};background:${CRM.type(t).bg};color:${CRM.type(t).color}` : 'border-color:var(--c-line);color:var(--c-ink2)'"
                          @click="sf.data.type = t">
                    <span x-html="CRM.icon(t, 'w-5 h-5')"></span><span x-text="CRM.type(t).label"></span>
                  </button>
                </template>
              </div>
            </div>
          </template>
          <template x-if="sf.mode !== 'note'">
            <div>
              <label class="clbl" x-text="sf.mode === 'log' ? 'When did it happen?' : 'Date & time'"></label>
              <input type="datetime-local" class="cin" x-model="sf.data.scheduled_at" required>
              <div class="flex flex-wrap gap-1.5 mt-2" x-show="sf.mode !== 'log'">
                <button type="button" class="cbtn sm" @click="sf.data.scheduled_at = CRM.suggestAt(0, Math.min(new Date().getHours() + 2, 20))">Later today</button>
                <button type="button" class="cbtn sm" @click="sf.data.scheduled_at = CRM.suggestAt(1)">Tomorrow 10am</button>
                <button type="button" class="cbtn sm" @click="sf.data.scheduled_at = CRM.suggestAt(3)">In 3 days</button>
                <button type="button" class="cbtn sm" @click="sf.data.scheduled_at = CRM.suggestAt(7)">Next week</button>
              </div>
            </div>
          </template>
          <template x-if="sf.mode === 'log'">
            <div>
              <label class="clbl">Outcome</label>
              <select class="cin" x-model="sf.data.outcome">
                <option value="">—</option>
                <template x-for="(label, key) in CRM.OUTCOMES" :key="key"><option :value="key" x-text="label"></option></template>
              </select>
            </div>
          </template>
          <div>
            <label class="clbl" x-text="sf.mode === 'note' ? 'Note' : 'Notes'"></label>
            <textarea class="cin" rows="3" x-model="sf.data.notes" :required="sf.mode === 'note'"
                      :placeholder="sf.mode === 'log' ? 'What was discussed?' : sf.mode === 'note' ? 'Write a note…' : 'Agenda / talking points…'"></textarea>
          </div>
          <template x-if="sf.mode === 'schedule' || sf.mode === 'edit'">
            <div>
              <label class="clbl">Assigned to</label>
              <select class="cin" x-model="sf.data.assigned_to">
                <option value="">Lead owner</option>
                <template x-for="u in (meta?.users ?? []).filter(u => u.in_team || String(u.id) === String(sf.data.assigned_to))" :key="u.id"><option :value="u.id" x-text="u.name" :selected="String(u.id) === String(sf.data.assigned_to)"></option></template>
              </select>
              <div class="chint">🔔 They'll get a dashboard notification on the day.</div>
            </div>
          </template>
          <div class="cerr" x-show="sf.error" x-text="sf.error"></div>
        </div>
        <div class="cmodal-ft">
          <button type="button" class="cbtn" @click="sf.open = false">Cancel</button>
          <button type="submit" class="cbtn pri" :disabled="sf.saving" x-text="sf.saving ? 'Saving…' : ({ schedule: 'Schedule', edit: 'Save', log: 'Log it', note: 'Add note' }[sf.mode])"></button>
        </div>
      </form>
    </div>
  </div>

  {{-- ── Complete with outcome (+ chain next) ── --}}
  <div x-show="cf.open" x-cloak @keydown.escape.window="cf.open = false">
    <div class="cbackdrop" x-transition:enter="t-fade-enter" x-transition:enter-start="t-fade-from" @click="cf.open = false"></div>
    <div class="cmodal-wrap" @click.self="cf.open = false">
      <form class="cmodal" x-show="cf.open" x-transition:enter="t-pop-enter" x-transition:enter-start="t-pop-from" @submit.prevent="saveComplete()">
        <div class="cmodal-hd">
          <div class="flex items-center gap-3">
            <div class="cfu-ic" :style="cf.act && CRM.badge(CRM.type(cf.act.type))" x-html="cf.act && CRM.icon(cf.act.type)"></div>
            <div>
              <div class="text-[16px] font-extrabold tracking-tight">Complete Follow-up</div>
              <div class="text-[12.5px] cmuted" x-text="cf.act ? CRM.type(cf.act.type).label + ' · ' + (cf.act.lead?.customer_name ?? '') : ''"></div>
            </div>
          </div>
          <button type="button" class="cx" @click="cf.open = false"><svg class="w-5 h-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path d="M6 18L18 6M6 6l12 12"/></svg></button>
        </div>
        <div class="cmodal-bd space-y-4">
          <div>
            <label class="clbl">How did it go?</label>
            <div class="cchips">
              <template x-for="(label, key) in CRM.OUTCOMES" :key="key">
                <button type="button" class="cchip" :class="cf.data.outcome === key && 'on'" :style="cf.data.outcome === key ? 'color:#4f46e5;background:#eef2ff' : ''"
                        @click="cf.data.outcome = cf.data.outcome === key ? '' : key" x-text="label"></button>
              </template>
            </div>
          </div>
          <div>
            <label class="clbl">Notes</label>
            <textarea class="cin" rows="3" x-model="cf.data.result_notes" placeholder="Key points from the conversation…"></textarea>
          </div>
          <div>
            <label class="clbl">Update lead temperature</label>
            <div class="cseg">
              <template x-for="(t, key) in CRM.TEMPS" :key="key">
                <button type="button" :class="cf.data.temperature === key && 'on'" @click="cf.data.temperature = cf.data.temperature === key ? '' : key"><span x-text="t.emoji"></span><span x-text="t.label"></span></button>
              </template>
            </div>
          </div>
          <div class="rounded-2xl p-4" style="background:var(--c-soft);border:1px solid var(--c-line)">
            <label class="flex items-center gap-2 text-[13px] font-bold cursor-pointer">
              <input type="checkbox" x-model="cf.chain" class="rounded"> Schedule the next follow-up
            </label>
            <div x-show="cf.chain" class="grid grid-cols-2 gap-3 mt-3">
              <select class="cin" x-model="cf.next.type">
                <template x-for="t in CRM.SCHEDULE_TYPES" :key="t"><option :value="t" x-text="CRM.type(t).label" :selected="cf.next.type === t"></option></template>
              </select>
              <input type="datetime-local" class="cin" x-model="cf.next.scheduled_at" :required="cf.chain">
              <div class="col-span-2 flex flex-wrap gap-1.5">
                <button type="button" class="cbtn sm" @click="cf.next.scheduled_at = CRM.suggestAt(1)">Tomorrow</button>
                <button type="button" class="cbtn sm" @click="cf.next.scheduled_at = CRM.suggestAt(3)">+3 days</button>
                <button type="button" class="cbtn sm" @click="cf.next.scheduled_at = CRM.suggestAt(7)">+1 week</button>
                <button type="button" class="cbtn sm" @click="cf.next.scheduled_at = CRM.suggestAt(14)">+2 weeks</button>
              </div>
              <input class="cin col-span-2" x-model="cf.next.notes" placeholder="Note for next time (optional)">
            </div>
          </div>
          <div class="cerr" x-show="cf.error" x-text="cf.error"></div>
        </div>
        <div class="cmodal-ft">
          <button type="button" class="cbtn" @click="cf.open = false">Cancel</button>
          <button type="submit" class="cbtn pri" :disabled="cf.saving">
            <svg fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.4"><path stroke-linecap="round" stroke-linejoin="round" d="M5 13l4 4L19 7"/></svg>
            <span x-text="cf.saving ? 'Saving…' : 'Mark as Done'"></span>
          </button>
        </div>
      </form>
    </div>
  </div>
</div>
</template>
