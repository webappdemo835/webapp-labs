// check-i18n.mjs <dir> — ตรวจความครบคำแปล th/en: รหัสข้อความ (logical id) + รูปพหูพจน์ตามภาษา (Intl.PluralRules) + ค่าว่าง + {{placeholder}} ตรงกัน + ทดสอบจริงกับ i18next โดยปิด fallback
import fs from 'node:fs'; import i18next from 'i18next';
const dir = process.argv[2]; const LANGS = ['th', 'en'];
const flat = (o, p = '') => Object.entries(o).flatMap(([k, v]) => typeof v === 'object' && v ? flat(v, p + k + '.') : [[p + k, v]]);
const res = Object.fromEntries(LANGS.map((l) => [l, Object.fromEntries(flat(JSON.parse(fs.readFileSync(`${dir}/${l}.json`, 'utf8'))))]));
const split = (k) => { const m = k.match(/^(.*)_(zero|one|two|few|many|other)$/); return m ? { id: m[1], cat: m[2] } : { id: k, cat: null }; };
const ids = new Map(); for (const l of LANGS) for (const k of Object.keys(res[l])) { const { id, cat } = split(k); const e = ids.get(id) ?? { plural: false }; if (cat) e.plural = true; ids.set(id, e); }
const ph = (s) => [...String(s).matchAll(/\{\{\s*(\w+)\s*\}\}/g)].map((m) => m[1]).sort().join(',');
const errs = [];
for (const [id, e] of ids) {
  const phs = {};
  for (const l of LANGS) {
    const keys = e.plural ? new Intl.PluralRules(l).resolvedOptions().pluralCategories.map((c) => `${id}_${c}`) : [id];
    for (const k of keys) { const v = res[l][k]; if (v === undefined) errs.push(`${l}: ขาด ${k}`); else if (String(v).trim() === '') errs.push(`${l}: ค่าว่าง ${k}`); else (phs[l] ??= new Set()).add(ph(v)); }
  }
  if (phs.th && phs.en && [...phs.th].join('|') !== [...phs.en].join('|')) errs.push(`placeholder ไม่ตรง ${id}: th={${[...phs.th]}} en={${[...phs.en]}}`);
}
// รันจริงกับ i18next โดยปิด fallback: key ที่ต้องมีต้องแปลออกมาไม่เท่ากับชื่อ key
for (const l of LANGS) {
  const inst = i18next.createInstance(); await inst.init({ lng: l, fallbackLng: false, resources: { [l]: { translation: JSON.parse(fs.readFileSync(`${dir}/${l}.json`, 'utf8')) } }, interpolation: { escapeValue: false } });
  for (const [id, e] of ids) { const out = e.plural ? [0, 1, 2, 5].map((n) => inst.t(id, { count: n, name: 'x' })) : [inst.t(id, { name: 'x' })]; if (out.some((x) => x === id || x === '')) errs.push(`i18next(${l}, fallback ปิด): ${id} -> ${JSON.stringify(out)}`); }
}
console.log(errs.length ? errs.map((x) => 'FAIL ' + x).join('\n') + `\nRESULT: FAIL (${errs.length})` : 'RESULT: PASS'); process.exit(errs.length ? 1 : 0);
