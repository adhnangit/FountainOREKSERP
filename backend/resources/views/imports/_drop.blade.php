{{-- Upload drop zone. $call = JS call with FILES where the FileList goes, e.g. "uploadDocs(FILES, 'proforma')". --}}
<label class="idrop no-print" x-show="can.manage" x-data="{ over: false }" :class="over ? 'over' : ''"
       @dragover.prevent="over = true" @dragleave="over = false"
       @drop.prevent="over = false; {{ str_replace('FILES', '$event.dataTransfer.files', $call) }}">
  <input type="file" class="hidden" {{ ($multiple ?? true) ? 'multiple' : '' }} accept="{{ $accept ?? '.pdf,.jpg,.jpeg,.png,.webp,.heic,.doc,.docx,.xls,.xlsx' }}"
         @change="{{ str_replace('FILES', '$event.target.files', $call) }}; $event.target.value = ''">
  <div class="flex items-center justify-center" style="color:var(--i-acc)" x-html="IMP.icon('{{ $icon ?? 'upload' }}', 'w-5 h-5')"></div>
  <div class="t mt-1">{{ $label ?? 'Drop files here, or click to choose' }}</div>
  <div class="s">{{ $hint ?? 'PDF, image, Word or Excel · up to 20 MB each' }}</div>
</label>
