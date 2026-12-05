// ai-integration.mjs — ตรวจ integration จริงของ POST /api/v1/ai/suggestions (Node 26, ไม่มี dependency)
// ใช้: node ai-integration.mjs paths|chaos <label>|redirect      ต้องเริ่ม Laravel (8000) และ ai-service (8100) ก่อน
// env: DEMO_PW (รหัสสาธิตของ seeder), LARAVEL_ROOT (โฟลเดอร์ Laravel เพื่ออ่าน storage/logs/ai-suggestions.log),
//      API (ค่าเริ่มต้น http://127.0.0.1:8000), ORIGIN (ค่าเริ่มต้น http://127.0.0.1:5173), TOKEN_MEMBER/TOKEN_READONLY/TOKEN_GUEST (ถ้าจะตรวจเส้น Bearer)
// ไม่พิมพ์คีย์หรือรหัสผ่านเด็ดขาด
import { readFileSync, existsSync } from 'node:fs';
import { join } from 'node:path';

const API = process.env.API ?? 'http://127.0.0.1:8000';
const ORIGIN = process.env.ORIGIN ?? 'http://127.0.0.1:5173';
const [mode = 'paths', label = 'run'] = process.argv.slice(2);

class Session {
  jar = new Map();
  async fetch(path, { method = 'GET', body, headers = {} } = {}) {
    const h = { Accept: 'application/json', Origin: ORIGIN, ...headers };
    if (this.jar.size) h.Cookie = [...this.jar].map(([k, v]) => `${k}=${v}`).join('; ');
    const x = this.jar.get('XSRF-TOKEN');
    if (x && method !== 'GET' && !('X-XSRF-TOKEN' in h) && h['X-XSRF-TOKEN'] !== null) h['X-XSRF-TOKEN'] = decodeURIComponent(x);
    for (const k of Object.keys(h)) if (h[k] === null) delete h[k];
    if (body !== undefined && !h['Content-Type']) h['Content-Type'] = 'application/json';
    const t0 = performance.now();
    const res = await fetch(API + path, { method, headers: h, body: body === undefined ? undefined : (typeof body === 'string' ? body : JSON.stringify(body)), redirect: 'manual' });
    const ms = Math.round(performance.now() - t0);
    for (const c of res.headers.getSetCookie()) { const [kv] = c.split(';'); const i = kv.indexOf('='); this.jar.set(kv.slice(0, i), kv.slice(i + 1)); }
    const text = await res.text();
    let json = null; try { json = JSON.parse(text); } catch { /* not json */ }
    return { status: res.status, ms, type: res.headers.get('content-type'), retryAfter: res.headers.get('retry-after'), json, text };
  }
  async login(email) {
    await this.fetch('/sanctum/csrf-cookie');
    const r = await this.fetch('/api/v1/auth/login', { method: 'POST', body: { email, password: process.env.DEMO_PW ?? '' } });
    return r.status;
  }
}
const lastLog = () => {
  const root = process.env.LARAVEL_ROOT; if (!root) return null;
  const f = join(root, 'storage', 'logs', 'ai-suggestions.log'); if (!existsSync(f)) return null;
  const lines = readFileSync(f, 'utf8').trim().split('\n').filter((l) => l.includes('ai_suggestion'));
  const m = lines.at(-1)?.match(/\{.*\}/); return m ? JSON.parse(m[0]) : null;
};
const row = (name, got, want) => { const ok = String(got) === String(want); if (!ok) process.exitCode = 1; console.log(`${ok ? 'PASS' : 'FAIL'}  ${name} = ${got}${ok ? '' : ` (ต้องได้ ${want})`}`); };
const BODY = { title: 'แก้บั๊กตะกร้าสินค้า' };

if (mode === 'paths') {
  // เส้นที่ 1: React -> Laravel = คุกกี้เซสชัน + CSRF
  const s = new Session();
  row('login (member, session)', await s.login('somying@example.com'), 200);
  const ok = await s.fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY });
  row('POST ai cookie+XSRF', ok.status, 200);
  row('คำตอบมี data.category', typeof ok.json?.data?.category, 'string');
  row('คำตอบไม่มีคีย์ของบริการ', process.env.AI_SERVICE_KEY ? String(ok.text.includes(process.env.AI_SERVICE_KEY)) : 'skipped', process.env.AI_SERVICE_KEY ? 'false' : 'skipped');
  row('POST ai ไม่ใส่ X-XSRF-TOKEN', (await s.fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { 'X-XSRF-TOKEN': null } })).status, 419);
  row('POST ai ไม่มีคุกกี้ มี Origin (CSRF ตัดสินก่อน)', (await new Session().fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY })).status, 419);
  row('POST ai ไม่มีทั้งคุกกี้และ Origin', (await new Session().fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { Origin: null } })).status, 401);
  const g = new Session(); row('login (guest)', await g.login('somsri@example.com'), 200);
  const before = lastLog()?.request_id;
  row('guest POST ai = 403 (Policy)', (await g.fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY })).status, 403);
  if (process.env.LARAVEL_ROOT) row('guest ไม่ก่อคำขอออก (log ไม่เพิ่ม)', lastLog()?.request_id === before, true);
  // เส้นที่ 2: Postman/Newman -> Laravel = Bearer (ไม่มี Origin/คุกกี้)
  for (const [name, env, want] of [['member', 'TOKEN_MEMBER', 200], ['read-only', 'TOKEN_READONLY', 403], ['guest write-token', 'TOKEN_GUEST', 403]]) {
    if (!process.env[env]) { console.log(`SKIP  Bearer ${name} (ไม่ได้ตั้ง ${env})`); continue; }
    row(`Bearer ${name}`, (await new Session().fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { Origin: null, Authorization: `Bearer ${process.env[env]}` } })).status, want);
  }
  row('Bearer ผิด', (await new Session().fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { Origin: null, Authorization: 'Bearer not-a-token' } })).status, 401);
  if (process.env.AI_SERVICE_KEY) row('คีย์ของ ai-service ใช้เข้า Laravel ไม่ได้', (await new Session().fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { Origin: null, Authorization: `Bearer ${process.env.AI_SERVICE_KEY}` } })).status, 401);
} else if (mode === 'chaos' || mode === 'redirect') {
  // หนึ่งคำขอ แล้วบันทึก elapsed, status, Content-Type, Retry-After, attempts (จาก log ของ Laravel; ไม่พิมพ์คีย์)
  // ถ้ามี TOKEN_MEMBER ใช้ Bearer (ไม่ติดตัวจำกัดการล็อกอิน); ไม่มีก็ล็อกอินด้วยเซสชันของ somying
  const s = new Session(); let r;
  if (process.env.TOKEN_MEMBER) {
    r = await s.fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY, headers: { Origin: null, Authorization: `Bearer ${process.env.TOKEN_MEMBER}` } });
  } else {
    const st = await s.login('somying@example.com');
    if (st !== 200) { console.log(`login failed: ${st}`); process.exit(2); }
    r = await s.fetch('/api/v1/ai/suggestions', { method: 'POST', body: BODY });
  }
  const log = lastLog();
  console.log(JSON.stringify({ label, elapsed_s: +(r.ms / 1000).toFixed(2), status: r.status, content_type: r.type, retry_after: r.retryAfter, attempts: log?.attempts ?? 'n/a', error_category: log?.error_category ?? 'n/a', problem_title: r.json?.title ?? null }));
} else { console.log('usage: node ai-integration.mjs paths|chaos <label>|redirect'); process.exit(1); }
