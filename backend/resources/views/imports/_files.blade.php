{{-- Document chips. $list = JS expression for an array of import documents. --}}
<div class="ifiles">
  <template x-for="d in {{ $list }}" :key="d.id">
    <div class="ifile">
      <a :href="d.url" target="_blank" rel="noopener" class="flex items-center gap-2.5 min-w-0" style="text-decoration:none;color:inherit" :title="d.file_name">
        <div class="th">
          <template x-if="d.is_image"><img :src="d.url" alt=""></template>
          <template x-if="!d.is_image"><span x-text="IMP.ext(d.file_name)"></span></template>
        </div>
        <div class="min-w-0"><div class="nm" x-text="d.file_name"></div><div class="sz" x-text="IMP.fileSize(d.size) + ' · ' + IMP.date(d.created_at)"></div></div>
      </a>
      <a class="x" :href="d.url + '?download=1'" title="Download" x-html="IMP.icon('upload', 'w-3.5 h-3.5 rotate-180')"></a>
      <button type="button" class="x" title="Delete" x-show="can.delete" @click="removeDoc(d)" x-html="IMP.icon('trash', 'w-3.5 h-3.5')"></button>
    </div>
  </template>
</div>
