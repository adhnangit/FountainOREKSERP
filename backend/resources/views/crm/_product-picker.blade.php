{{-- Product picker for a quotation item `it` — needs crmProductPickerMixin() in the page's x-data. --}}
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
