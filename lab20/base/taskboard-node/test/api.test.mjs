// api.test.mjs — [เสริม] node:test + fetch : เปิด server ที่พอร์ต 0 (ระบบเลือกพอร์ตว่างให้) แล้วปิดใน after()
// รัน: npm.cmd test  (หรือ node --test)  ต้องจบด้วย exit code 0 ; ไม่ปิด server = โปรเซสไม่จบ
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import fs from 'node:fs';
import { createApp } from '../src/app.js';
import { createService } from '../src/service.js';
import { createRepository } from '../src/repository.js';

const tokens = JSON.parse(fs.readFileSync(new URL('../data/tokens.json', import.meta.url), 'utf8'));
const admin = Object.keys(tokens).find((k) => tokens[k].name === 'tokenAdmin');
let server; let base;
before(async () => {
  server = createApp({ tokens }).listen(0, '127.0.0.1');
  await new Promise((resolve) => server.once('listening', resolve));
  base = `http://127.0.0.1:${server.address().port}`;
});
after(() => server.close());

test('กติกาสถานะ: ข้ามขั้น todo → done ถูกปฏิเสธด้วย 409', () => {
  const repo = createRepository(); const svc = createService(repo);
  assert.throws(() => svc.update(repo.findTask(5), { status: 'done' }), (e) => e.status === 409);
  assert.equal(svc.update(repo.findTask(5), { status: 'doing' }).status, 'doing');
});
test('ไม่มี token = 401 problem+json พร้อม WWW-Authenticate', async () => {
  const r = await fetch(`${base}/api/v1/tasks`);
  assert.equal(r.status, 401);
  assert.match(r.headers.get('content-type'), /application\/problem\+json/);
  assert.equal(r.headers.get('www-authenticate'), 'Bearer');
});
test('มี token: GET /tasks = 200 และ meta.total = 10', async () => {
  const r = await fetch(`${base}/api/v1/tasks`, { headers: { Authorization: `Bearer ${admin}` } });
  assert.equal(r.status, 200);
  assert.equal((await r.json()).meta.total, 10);
});
