{{-- Specification editor for one import machine — same behaviour as the product
     editor (products/_specs). Use inside a loop that has `it` (an item with .specifications). --}}
@include('products._spec-lib')
<div x-data="impSpecEditor(it)" x-effect="step === 'specs' && regrow()">
  <div class="flex items-center gap-3 mb-3">
    <div class="w-8 h-8 rounded-lg flex items-center justify-center flex-shrink-0" style="background:var(--i-acc-soft);color:var(--i-acc)" x-html="IMP.icon('clipboard')"></div>
    <div class="flex-1 min-w-0">
      <div class="text-[13px] font-bold">Machine Specifications</div>
      <div class="text-[11.5px] imuted"><span x-text="SpecLib.filled(item.specifications) + ' of ' + item.specifications.length + ' filled'"></span> · leave blank what doesn't apply — empty rows aren't saved</div>
    </div>
    <button type="button" class="text-[12px] font-bold whitespace-nowrap no-print" style="color:var(--i-acc)" x-show="can.manage" @click="pasteOpen = !pasteOpen">📋 Paste a spec list</button>
  </div>

  {{-- Paste: "Label : value" lines; lines without a colon continue the previous value --}}
  <div x-show="pasteOpen" x-cloak class="mb-3">
    <textarea x-model="pasteText" rows="6" class="iin" style="font-family:ui-monospace,SFMono-Regular,Menlo,monospace;font-size:12px"
              placeholder="Type : 13 Carbonated Soft Drink Valves&#10;Size : (Inch) : 48x33x38 (LxWxH)&#10;Pump : Procon Made in USA Pump&#10;…"></textarea>
    <div class="flex items-center justify-between gap-3 mt-2">
      <p class="text-[11.5px] imuted">One <b>Label : value</b> per line. Lines without a colon continue the line above.</p>
      <div class="flex gap-2 flex-shrink-0">
        <button type="button" class="ibtn sm" @click="pasteOpen = false; pasteText = ''">Cancel</button>
        <button type="button" class="ibtn pri sm" :disabled="!pasteText.trim()" @click="applyPaste()">Fill the fields</button>
      </div>
    </div>
  </div>

  <div class="flex flex-col gap-2">
    <template x-for="(s, i) in item.specifications" :key="s._k">
      <div class="flex items-start gap-2 rounded-lg transition-shadow"
           :draggable="dragArmed === s._k"
           @dragstart="dragFrom = i; $event.dataTransfer.effectAllowed = 'move'; $event.dataTransfer.setData('text/plain', s.label)"
           @dragover.prevent="dragOver = i"
           @drop.prevent="SpecLib.move(item.specifications, dragFrom, i)"
           @dragend="dragArmed = dragFrom = dragOver = null"
           :class="dragFrom === i ? 'opacity-40' : ''"
           :style="dragFrom !== null && dragOver === i && dragFrom !== i ? { boxShadow: (dragFrom < i ? '0 3px 0 #10b981' : '0 -3px 0 #10b981') } : {}">
        {{-- Order: drag the handle, or step with the arrows --}}
        <div class="flex items-center flex-shrink-0 mt-1.5 no-print" x-show="can.manage">
          <span class="w-5 h-8 flex items-center justify-center rounded select-none imuted" style="cursor:grab" title="Drag to reorder"
                @mousedown="dragArmed = s._k" @mouseup="dragArmed = null">⠿</span>
          <div class="flex flex-col">
            <button type="button" class="w-5 h-4 leading-none text-[9px] rounded imuted disabled:opacity-20" :disabled="i === 0" @click="SpecLib.move(item.specifications, i, i - 1)" title="Move up">▲</button>
            <button type="button" class="w-5 h-4 leading-none text-[9px] rounded imuted disabled:opacity-20" :disabled="i === item.specifications.length - 1" @click="SpecLib.move(item.specifications, i, i + 1)" title="Move down">▼</button>
          </div>
        </div>
        <input type="text" x-model="s.label" class="iin" style="width:34%;max-width:210px;font-weight:650" placeholder="Label" maxlength="100">
        <textarea x-model="s.value" rows="1" class="iin flex-1" style="resize:none;overflow-y:hidden" maxlength="1000"
                  :placeholder="s.hint || 'Value'" x-init="$nextTick(() => SpecLib.grow($el))" @input="SpecLib.grow($el)"></textarea>
        <button type="button" class="ibtn ghost icon danger mt-0.5 no-print" x-show="can.manage" @click="item.specifications.splice(i, 1)" title="Remove this row" x-html="IMP.icon('x')"></button>
      </div>
    </template>
    <div x-show="!item.specifications.length" class="text-[12px] imuted py-2">No specifications for this machine.</div>
    <div class="flex flex-wrap gap-x-5 gap-y-1 pt-1 no-print" x-show="can.manage">
      <button type="button" class="text-[12px] font-bold" style="color:var(--i-acc)" @click="item.specifications.push(SpecLib.row())">+ Add a row</button>
      <button type="button" class="text-[12px] font-bold" style="color:var(--i-acc)" x-show="SpecLib.missing(item.specifications).length" @click="SpecLib.addMissing(item.specifications)"
              x-text="item.specifications.length ? '+ Add the missing machine fields (' + SpecLib.missing(item.specifications).length + ')' : '+ Use the machine fields'"></button>
      <button type="button" class="text-[12px] font-bold imuted hover:text-red-500" x-show="item.specifications.length && !SpecLib.filled(item.specifications)" @click="item.specifications.splice(0)">Remove all rows</button>
    </div>
  </div>
</div>

@once
@push('scripts')
<script>
function impSpecEditor(item) {
  return {
    item, pasteOpen: false, pasteText: '', dragArmed: null, dragFrom: null, dragOver: null,
    // Fit every value box once the step is on screen (they can't be measured while hidden).
    regrow() { this.$nextTick(() => setTimeout(() => this.$root.querySelectorAll('textarea[rows="1"]').forEach(el => SpecLib.grow(el)), 0)); },
    applyPaste() {
      const r = SpecLib.applyPaste(this.item.specifications, this.pasteText);
      if (!r) { toast('Nothing to fill — use one "Label : value" per line', 'error'); return; }
      this.pasteText = ''; this.pasteOpen = false;
      this.regrow();
      toast(r.filled + ' field' + (r.filled === 1 ? '' : 's') + ' filled' + (r.added ? ', ' + r.added + ' added' : ''), 'success');
    },
  };
}
</script>
@endpush
@endonce
