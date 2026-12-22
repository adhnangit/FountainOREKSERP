{{-- Machine specifications editor — shared by products/create and products/edit.
     The page's Alpine component must spread productSpecMixin() and hold form.specifications. --}}
<div class="card overflow-hidden">
  <div class="flex items-center gap-3 px-6 py-4 border-b border-gray-100 dark:border-gray-700 bg-gray-50/60 dark:bg-gray-800/40">
    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background:#eef2ff">
      <svg class="w-4 h-4" style="color:#1B3EB6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2">
        <path stroke-linecap="round" stroke-linejoin="round" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
      </svg>
    </div>
    <div class="flex-1 min-w-0">
      <h3 class="text-sm font-semibold text-gray-800 dark:text-gray-100">Machine Specifications</h3>
      <p class="text-xs text-gray-400 mt-0.5">
        <span x-text="specFilled() + ' of ' + form.specifications.length + ' filled'"></span> · leave blank what doesn't apply — empty rows aren't saved
      </p>
    </div>
    <button type="button" @click="specPasteOpen = !specPasteOpen" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800 whitespace-nowrap">📋 Paste a spec list</button>
  </div>

  {{-- Paste: "Label : value" lines; lines without a colon continue the previous value --}}
  <div x-show="specPasteOpen" x-cloak class="px-6 pt-4">
    <textarea x-model="specPasteText" rows="6" class="input font-mono text-xs"
              placeholder="Type : 13 Carbonated Soft Drink Valves&#10;Size : (Inch) : 48x33x38 (LxWxH)&#10;Pump : Procon Made in USA Pump&#10;…"></textarea>
    <div class="flex items-center justify-between gap-3 mt-2">
      <p class="text-xs text-gray-400">One <b>Label : value</b> per line. Lines without a colon continue the line above.</p>
      <div class="flex gap-2 flex-shrink-0">
        <button type="button" class="btn-secondary text-xs" @click="specPasteOpen = false; specPasteText = ''">Cancel</button>
        <button type="button" class="btn-primary text-xs" :disabled="!specPasteText.trim()" @click="applySpecPaste()">Fill the fields</button>
      </div>
    </div>
  </div>

  <div class="px-6 py-4 space-y-2">
    <template x-for="(s, i) in form.specifications" :key="s._k">
      <div class="flex items-start gap-2 rounded-lg transition-shadow"
           :draggable="specDragArmed === s._k"
           @dragstart="specDragFrom = i; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', s.label)"
           @dragover.prevent="specDragOver = i"
           @drop.prevent="moveSpec(specDragFrom, i)"
           @dragend="specDragArmed = specDragFrom = specDragOver = null"
           :class="specDragFrom === i ? 'opacity-40' : ''"
           :style="specDragFrom !== null && specDragOver === i && specDragFrom !== i ? { boxShadow: (specDragFrom < i ? '0 3px 0 #6366f1' : '0 -3px 0 #6366f1') } : {}">
        {{-- Order: drag the handle, or step with the arrows --}}
        <div class="flex items-center flex-shrink-0 mt-1.5">
          <span class="w-5 h-8 flex items-center justify-center rounded text-gray-300 hover:text-gray-500 hover:bg-gray-100 dark:hover:bg-gray-700 select-none"
                style="cursor:grab" title="Drag to reorder"
                @mousedown="specDragArmed = s._k" @mouseup="specDragArmed = null">⠿</span>
          <div class="flex flex-col">
            <button type="button" class="w-5 h-4 leading-none text-[9px] rounded text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 disabled:opacity-20 disabled:hover:bg-transparent" :disabled="i === 0" @click="moveSpec(i, i - 1)" title="Move up">▲</button>
            <button type="button" class="w-5 h-4 leading-none text-[9px] rounded text-gray-400 hover:text-indigo-600 hover:bg-indigo-50 disabled:opacity-20 disabled:hover:bg-transparent" :disabled="i === form.specifications.length - 1" @click="moveSpec(i, i + 1)" title="Move down">▼</button>
          </div>
        </div>
        <input type="text" x-model="s.label" class="input text-sm font-semibold" style="width:34%;max-width:210px" placeholder="Label" maxlength="100" />
        <textarea x-model="s.value" rows="1" class="input text-sm flex-1 resize-none" style="overflow-y:hidden" maxlength="1000"
                  :placeholder="s.hint || 'Value'" x-init="$nextTick(() => specGrow($el))" @input="specGrow($el)"></textarea>
        <button type="button" @click="form.specifications.splice(i, 1)" class="mt-2 w-7 h-7 flex-shrink-0 rounded-lg text-gray-400 hover:text-red-500 hover:bg-red-50" title="Remove this row">✕</button>
      </div>
    </template>
    <div x-show="!form.specifications.length" class="text-xs text-gray-400 py-2">No specifications — not every product needs them.</div>
    <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1">
      <button type="button" @click="addSpec()" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800">+ Add a row</button>
      <button type="button" x-show="specMissing().length" @click="addSpecTemplate()" class="text-xs font-semibold text-indigo-600 hover:text-indigo-800"
              x-text="form.specifications.length ? '+ Add the missing machine fields (' + specMissing().length + ')' : '+ Use the machine fields'"></button>
      <button type="button" x-show="form.specifications.length && !specFilled()" @click="form.specifications = []" class="text-xs font-semibold text-gray-400 hover:text-red-500">Remove all rows</button>
    </div>
  </div>
</div>

@include('products._spec-lib')
@once
@push('scripts')
<script>
// Product form wrapper around the shared SpecLib (products/_spec-lib).
function productSpecMixin() {
  return {
    specPasteOpen: false,
    specPasteText: '',
    /** Rows for the editor: saved rows, or the blank machine fields for a product that has none. */
    specRows(saved) { return SpecLib.rows(saved); },
    specFilled() { return SpecLib.filled(this.form.specifications); },
    specMissing() { return SpecLib.missing(this.form.specifications); },
    specDragArmed: null, specDragFrom: null, specDragOver: null,
    moveSpec(from, to) { SpecLib.move(this.form.specifications, from, to); },
    addSpec() { this.form.specifications.push(SpecLib.row()); },
    addSpecTemplate() { SpecLib.addMissing(this.form.specifications); },
    specGrow(el) { SpecLib.grow(el); },
    /** What the API receives: filled rows only, without the editor's own fields. */
    specPayload() { return SpecLib.payload(this.form.specifications); },
    applySpecPaste() {
      const r = SpecLib.applyPaste(this.form.specifications, this.specPasteText);
      if (!r) { toast('Nothing to fill — use one "Label : value" per line', 'error'); return; }
      this.specPasteText = '';
      this.specPasteOpen = false;
      this.$nextTick(() => this.$root.querySelectorAll('textarea').forEach(el => el.style.height && this.specGrow(el)));
      toast(r.filled + ' field' + (r.filled === 1 ? '' : 's') + ' filled' + (r.added ? ', ' + r.added + ' added' : ''), 'success');
    },
  };
}
</script>
@endpush
@endonce
