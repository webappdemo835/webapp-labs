// check_title.mjs — กติกา title ข้ามภาษา 19 กรณี (ต้องตรงกับ Laravel และ FastAPI)
import { call, tok, report } from './lib.mjs';
const NB = ' ', IDEO = '　';
const CASES = [['99 ASCII', 'a'.repeat(99), 1], ['100 ASCII', 'b'.repeat(100), 1], ['101 ASCII', 'c'.repeat(101), 0],
  ['emoji 100 ตัว (200 หน่วย UTF-16)', '😀'.repeat(100), 1], ['emoji 101 ตัว', '😁'.repeat(101), 0],
  ['"กิ" x50 = 100 code point', 'กิ'.repeat(50), 1], ['"กี" x51 = 102 code point', 'กี'.repeat(51), 0],
  ['NBSP รอบ "d"', `${NB}d${NB}`, 1], ['e x100 มี NBSP ครอบ (102 ดิบ)', `${NB}${'e'.repeat(100)}${NB}`, 1],
  ['ช่องว่างเต็มความกว้างรอบ "f"', `${IDEO}f${IDEO}`, 1], ['U+0085 รอบ "g"', '\u0085g\u0085', 1],
  ['ช่องว่าง ASCII ล้วน', '   ', 0], ['NBSP ล้วน', NB.repeat(3), 0], ['ZWSP ล้วน (U+200B)', '​', 0], ['BOM ล้วน (U+FEFF)', '﻿', 0],
  ['soft hyphen ล้วน (U+00AD)', '­', 0], ['ZWSP กลางชื่อ "h<ZWSP>i"', 'h​i', 1], ['สตริงว่าง', '', 0], ['j x100 + ช่องว่าง 3 ตัว', `${'j'.repeat(100)}   `, 1]];
const rows = [];
for (const [name, t, ok] of CASES) {
  const r = await call('POST', '/api/v1/tasks', { token: tok.tokenAdmin, body: JSON.stringify({ project_id: 1, title: t }) });
  rows.push({ name, ok: ok ? r.status === 201 : r.status === 422, detail: `status=${r.status}` });
}
report(rows);
