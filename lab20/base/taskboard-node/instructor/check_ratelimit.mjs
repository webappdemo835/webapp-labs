// check_ratelimit.mjs — R1: limiter 3 ครั้ง/60 วิ ต่อ token → ครั้งที่ 4 = 429 problem+json + Retry-After
// เริ่ม server ด้วย RATE_LIMIT_MAX=3 ก่อน: $env:RATE_LIMIT_MAX='3'; node src/server.js
import { call, tok, report } from './lib.mjs';
const rows = [];
for (let i = 1; i <= 3; i++) { const r = await call('GET', '/api/v1/tasks', { token: tok.tokenAdmin }); rows.push({ name: `ครั้งที่ ${i} = 200`, ok: r.status === 200, detail: `status=${r.status}` }); }
const r4 = await call('GET', '/api/v1/tasks', { token: tok.tokenAdmin });
const ra = Number(r4.headers.get('retry-after'));
rows.push({ name: 'ครั้งที่ 4 = 429 problem+json', ok: r4.status === 429 && r4.type === 'application/problem+json', detail: `status=${r4.status} type=${r4.type}` });
rows.push({ name: 'Retry-After เป็นจำนวนเต็ม 1–60', ok: Number.isInteger(ra) && ra >= 1 && ra <= 60, detail: `Retry-After=${r4.headers.get('retry-after')}` });
const other = await call('GET', '/api/v1/tasks', { token: tok.tokenMember });
rows.push({ name: 'token อื่นไม่ถูกจำกัดด้วย (นับต่อ token)', ok: other.status === 200, detail: `status=${other.status}` });
report(rows);
