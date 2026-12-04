// check_compound.mjs — คำขอผสมที่ผิดสองอย่างพร้อมกัน 28 แบบ: ตรวจลำดับ 405 → 401 → 404 → 415/400 → 403 → 422 → 409
// ใช้: node instructor/check_compound.mjs [http://127.0.0.1:3000]   (เซิร์ฟเวอร์ต้องเริ่มจากข้อมูลเริ่มต้น)
import { call, tok, report } from './lib.mjs';
const BAD = '{"title":', INV = '{"title":""}', OKB = '{"project_id":1,"title":"x"}';
const big = JSON.stringify({ title: 'x'.repeat(20000) });
const T = { adm: tok.tokenAdmin, mem: tok.tokenMember, gst: tok.tokenGuestWrite, bad: 'not-a-token', ro: tok.tokenReadOnly };
const CASES = [
  ['C1 token ผิด + JSON พัง (POST)', 'POST', '/api/v1/tasks', { who: 'bad', body: BAD }, 401],
  ['C2 token ผิด + Content-Type ผิด (POST)', 'POST', '/api/v1/tasks', { who: 'bad', body: OKB, type: 'text/plain' }, 401],
  ['C3 token ผิด + body 20 KB (POST)', 'POST', '/api/v1/tasks', { who: 'bad', body: big }, 401],
  ['C4 ไม่มี token + JSON พัง (PATCH)', 'PATCH', '/api/v1/tasks/1', { body: BAD }, 401],
  ['C5 งานไม่มี + JSON พัง (PATCH)', 'PATCH', '/api/v1/tasks/999999', { who: 'adm', body: BAD }, 404],
  ['C6 งานไม่มี + Content-Type ผิด (PATCH)', 'PATCH', '/api/v1/tasks/999999', { who: 'adm', body: INV, type: 'text/plain' }, 404],
  ['C7 งานไม่มี + body ผิด (PATCH)', 'PATCH', '/api/v1/tasks/999999', { who: 'adm', body: INV }, 404],
  ['C8 งานไม่มี + body 20 KB (PATCH)', 'PATCH', '/api/v1/tasks/999999', { who: 'adm', body: big }, 404],
  ['C9 id ไม่ใช่ตัวเลข + JSON พัง (PATCH)', 'PATCH', '/api/v1/tasks/abc', { who: 'adm', body: BAD }, 404],
  ['C10 PUT ไม่รองรับ + JSON พัง', 'PUT', '/api/v1/tasks/1', { who: 'adm', body: BAD }, 405],
  ['C11 DELETE collection + body ผิด', 'DELETE', '/api/v1/tasks', { who: 'adm', body: INV }, 405],
  ['C12 method ไม่รองรับ + token ผิด', 'PUT', '/api/v1/tasks/1', { who: 'bad', body: BAD }, 405],
  ['C13 guest + body ผิด (POST)', 'POST', '/api/v1/tasks', { who: 'gst', body: INV }, 403],
  ['C14 member งานคนอื่น + body ผิด (PATCH 3)', 'PATCH', '/api/v1/tasks/3', { who: 'mem', body: INV }, 403],
  ['C15 member งานคนอื่น + ฟิลด์เกิน (PATCH 3)', 'PATCH', '/api/v1/tasks/3', { who: 'mem', body: '{"zzz":1}' }, 403],
  ['C16 member งานคนอื่น + JSON พัง (PATCH 3)', 'PATCH', '/api/v1/tasks/3', { who: 'mem', body: BAD }, 400],
  ['C17 member งานคนอื่น + Content-Type ผิด (PATCH 3)', 'PATCH', '/api/v1/tasks/3', { who: 'mem', body: INV, type: 'text/plain' }, 415],
  ['C18 member DELETE (เฉพาะ admin)', 'DELETE', '/api/v1/tasks/6', { who: 'mem' }, 403],
  ['C19 งานตัวเอง + ฟิลด์เกิน + ข้ามขั้น (422 ก่อน 409)', 'PATCH', '/api/v1/tasks/5', { who: 'mem', body: '{"status":"done","zzz":1}' }, 422],
  ['C20 งานตัวเอง ข้ามขั้น todo→done', 'PATCH', '/api/v1/tasks/5', { who: 'mem', body: '{"status":"done"}' }, 409],
  ['C21 token อ่านอย่างเดียว + งานไม่มี (PATCH)', 'PATCH', '/api/v1/tasks/999999', { who: 'ro', body: INV }, 404],
  ['C22 token อ่านอย่างเดียว + JSON พัง งานมีจริง', 'PATCH', '/api/v1/tasks/5', { who: 'ro', body: BAD }, 400],
  ['C23 token อ่านอย่างเดียว + body ผิด งานมีจริง', 'PATCH', '/api/v1/tasks/5', { who: 'ro', body: INV }, 403],
  ['C24 token อ่านอย่างเดียว + GET งานไม่มี', 'GET', '/api/v1/tasks/999999', { who: 'ro' }, 404],
  ['C25 token อ่านอย่างเดียว + JSON พัง (POST)', 'POST', '/api/v1/tasks', { who: 'ro', body: BAD }, 400],
  ['C26 token อ่านอย่างเดียว + Content-Type ผิด (POST)', 'POST', '/api/v1/tasks', { who: 'ro', body: OKB, type: 'text/plain' }, 415],
  ['C27 token อ่านอย่างเดียว + body ถูก (POST)', 'POST', '/api/v1/tasks', { who: 'ro', body: OKB }, 403],
  ['C28 token อ่านอย่างเดียว + DELETE งานไม่มี', 'DELETE', '/api/v1/tasks/999999', { who: 'ro' }, 404],
];
const rows = [];
for (const [name, m, p, o, want] of CASES) {
  const r = await call(m, p, { token: o.who ? T[o.who] : undefined, body: o.body, type: o.type ?? 'application/json' });
  rows.push({ name, ok: r.status === want && r.type === 'application/problem+json', detail: `status=${r.status} want=${want} type=${r.type}` });
}
report(rows);
