// check_edges.mjs — กรณีขอบของการตรวจข้อมูล เทียบกับ Laravel (ค่าที่คาดคือสถานะที่ Laravel taskboard14 ตอบจริง ผู้สอนรันเทียบเมื่อ 3 ธ.ค. 2026)
// ต้องรันกับเซิร์ฟเวอร์ที่เพิ่งรีสตาร์ต (สร้างงานใหม่ได้สูงสุด 25 งาน) : node instructor/check_edges.mjs http://127.0.0.1:3000
import { call, tok, report } from './lib.mjs';
const t = tok.tokenAdmin; const rows = [];
const add = (name, ok, detail) => rows.push({ name, ok, detail });
// 1) เนื้อหาว่าง / ไม่ใช่ object : Laravel 400 ; {} ผ่านตัวอ่าน (POST ขาดฟิลด์ = 422, PATCH ไม่เปลี่ยนอะไร = 200)
for (const [m, p, b, want] of [['POST', '/api/v1/tasks', '', 400], ['POST', '/api/v1/tasks', '{}', 422], ['POST', '/api/v1/tasks', 'null', 400],
  ['POST', '/api/v1/tasks', '[]', 400], ['PATCH', '/api/v1/tasks/1', '', 400], ['PATCH', '/api/v1/tasks/1', '{}', 200], ['PATCH', '/api/v1/tasks/1', 'null', 400]]) {
  const r = await call(m, p, { token: t, body: b });
  add(`${m} body=${b === '' ? '(ว่าง)' : b}`, r.status === want, `status=${r.status} want=${want}`);
}
// 2) query ซ้ำ / อาร์เรย์ / ช่วงเลข : PHP ใช้ค่าที่มาทีหลังทับค่าก่อนหน้า (รวม page[]=1 กับ page=2 ทั้งสองลำดับ) และ Laravel ตัดช่องว่างของ status
for (const [q, want, check] of [['page=1&page=2', 200, (j) => j.meta.current_page === 2], ['page=2&page=1', 200, (j) => j.meta.current_page === 1],
  ['page[]=1', 422], ['page=99999999999999999999', 422], ['page=9007199254740991', 200], ['page=01', 422], ['page=%2B1', 200], ['page=-0', 422],
  ['page=%201', 200], ['per_page=5&per_page=7', 200, (j) => j.meta.per_page === 7], ['per_page=10&per_page=abc', 422], ['per_page=01', 422],
  ['status=todo&status=doing', 200, (j) => j.data.every((x) => x.status === 'doing')], ['status[]=todo', 422],
  ['page[]=1&page=2', 200, (j) => j.meta.current_page === 2], ['page=2&page[]=1', 422], ['page=2&page[x]=1', 422],
  ['page[=1&page=2', 200, (j) => j.meta.current_page === 2], ['%20page=3', 200, (j) => j.meta.current_page === 3],
  ['status[]=x&status=todo', 200, (j) => j.data.every((x) => x.status === 'todo')], ['status=todo&status[]=x', 422],
  ['status=%20doing%20', 200, (j) => j.data.length > 0 && j.data.every((x) => x.status === 'doing')], ['status=%20', 422],
  ['status=%20DOING', 422]]) {
  const r = await call('GET', `/api/v1/tasks?${q}`, { token: t });
  add(`GET ?${q}`, r.status === want && (!check || check(r.json)), `status=${r.status} want=${want}`);
}
// 3) ฟิลด์จำนวนเต็ม: "01" ไม่ผ่าน, "+1" "-0" " 1" 1.0 ผ่านตามกติกา PHP ; "" เป็น null
let n = 0;
const post = async (name, fields, want) => {
  const r = await call('POST', '/api/v1/tasks', { token: t, body: `{"title":"edge ${++n}",${fields}}` });
  add(`POST ${name}`, r.status === want, `status=${r.status} want=${want}`);
};
await post('project_id "01"', '"project_id":"01"', 422);
await post('project_id "+1"', '"project_id":"+1"', 201);
await post('project_id "-0"', '"project_id":"-0"', 422);
await post('project_id 1.0', '"project_id":1.0', 201);
await post('project_id " 1 " (มีช่องว่าง)', '"project_id":" 1 "', 201);
await post('project_id 99999999999999999999', '"project_id":99999999999999999999', 422);
await post('project_id 1.5', '"project_id":1.5', 422);
await post('assignee_id "" (ว่าง = null)', '"project_id":1,"assignee_id":""', 201);
await post('due_date "" (ว่าง = null)', '"project_id":1,"due_date":""', 201);
// 4) ที่ตั้งใจให้ต่างจาก Laravel (Express เข้มกว่า) : true ไม่ใช่เลข
await post('[ต่างโดยตั้งใจ] project_id true (Laravel รับเป็น 1)', '"project_id":true', 422);
report(rows);
