{{-- Machine specification rules shared by the product editor (products/_specs) and
     the import PO specification step (imports/_spec-editor): the standard machine
     fields, their example hints, and the "Label : value" paste parser. --}}
@once
@push('scripts')
<script>
window.SpecLib = (() => {
  // The standard machine fields, in the order the brochure lists them; the hint is the example shown in the empty box.
  const TEMPLATE = [
    ['Type', 'e.g. 13 carbonated soft drink valves with club soda lever, 1 non-carbonated juice'],
    ['Size (Inch)', 'e.g. 48x33x38 (LxWxH)'],
    ['Pump', 'e.g. Procon pump, made in USA'],
    ['Motor', 'e.g. 1/4 HP Crompton copper motor'],
    ['Body', 'e.g. Fully stainless steel food grade 304, heavy gauge, 100% S.S structure'],
    ['Carbonator', 'e.g. Carbonator made of S.S 304'],
    ['Inbuilt Water Tank', 'e.g. 250 litre water storage + 40 litre'],
    ['Chiller', 'e.g. Super strong cooling system, 1.5 Ton'],
    ['Compressor', 'e.g. Kirloskar Emerson (CR22)'],
    ['Syrup Tank', 'e.g. Brand new SS flavour tank'],
    ['Valve', 'e.g. Imported Lancer soda premix valve'],
    ['PVC Pipe', 'e.g. All food grade PVC pipe'],
    ['CO2 Regulator', 'e.g. Misatu CO2 regulator'],
    ['Show', 'e.g. LED frame for branding'],
  ];
  let k = 0;
  const norm = (t) => String(t ?? '').toLowerCase().replace(/pcv/g, 'pvc').replace(/[^a-z0-9]/g, '');
  const hintFor = (label) => TEMPLATE.find(([l]) => norm(l) === norm(label))?.[1] ?? '';
  const row = (label = '', value = '', hint = null) => ({ label, value, hint: hint ?? hintFor(label), _k: ++k });

  return {
    TEMPLATE, norm,
    row,
    /** Rows for an editor: saved rows, or the blank machine fields when there are none. */
    rows(saved) {
      const list = (saved ?? []).length ? saved : TEMPLATE.map(([label]) => ({ label, value: '' }));
      return list.map(r => row(r.label ?? '', r.value ?? ''));
    },
    filled(list) { return list.filter(s => String(s.label).trim() && String(s.value).trim()).length; },
    missing(list) {
      const have = new Set(list.map(s => norm(s.label)));
      return TEMPLATE.filter(([l]) => !have.has(norm(l)));
    },
    addMissing(list) { this.missing(list).forEach(([label, hint]) => list.push(row(label, '', hint))); },
    move(list, from, to) {
      if (from === null || from === undefined || to < 0 || to >= list.length || from === to) return;
      list.splice(to, 0, list.splice(from, 1)[0]);
    },
    /** What the API receives: filled rows only, without the editor's own fields. */
    payload(list) {
      return list.map(s => ({ label: String(s.label).trim(), value: String(s.value).trim() })).filter(s => s.label && s.value);
    },
    // Fit the box to its text (border included), so it never needs a scrollbar.
    // A hidden box (e.g. a step not on screen yet) measures 0 — leave it at its natural size until it shows.
    grow(el) {
      if (!el.getClientRects().length) { el.style.height = ''; return; }
      el.style.height = 'auto'; el.style.height = (el.scrollHeight + el.offsetHeight - el.clientHeight) + 'px'; },
    /**
     * "Label : value" lines → fill matching rows of `list` (a near match counts, e.g. "Inbuild" = "Inbuilt");
     * add the rest. Returns { filled, added }, or null when nothing could be read.
     */
    applyPaste(list, text) {
      const known = [...TEMPLATE.map(([l]) => l), ...list.map(s => s.label)].filter(Boolean);
      const parsed = [];
      for (let line of String(text).split(/\r?\n/)) {
        line = line.trim();
        if (!line) continue;
        let m = line.match(/^([^:]{1,40}?)\s*:\s*(.*)$/);
        if (!m) {
          // "Compressor Kirloskar …" — a known label with the colon left out
          const lbl = known.find(l => norm(line).startsWith(norm(l)) && norm(l).length >= 3);
          if (lbl && line.length > lbl.length) m = [null, line.slice(0, lbl.length), line.slice(lbl.length)];
        }
        if (m) {
          let [, label, value] = m;
          const unit = value.match(/^(\([^)]*\))\s*:\s*(.*)$/);   // "Size : (Inch) : 48x33x38"
          if (unit) { label += ' ' + unit[1]; value = unit[2]; }
          parsed.push({ label: label.trim(), value: value.trim() });
        } else if (parsed.length) {
          const p = parsed[parsed.length - 1];
          p.value = (p.value + (/^\d/.test(line) ? '\n' : ' ') + line).trim();   // "1 Non Carbonated …" starts a new item
        } else {
          parsed.push({ label: 'Details', value: line });
        }
      }
      if (!parsed.length) return null;
      const key = (t) => norm(t).slice(0, 4);
      let filled = 0, added = 0;
      for (const p of parsed) {
        const r = list.find(s => norm(s.label) === norm(p.label))
               ?? list.find(s => key(s.label) && key(s.label) === key(p.label));
        if (r) { r.value = p.value; filled++; }
        else { list.push(row(p.label, p.value, '')); added++; }
      }
      return { filled, added };
    },
  };
})();
</script>
@endpush
@endonce
