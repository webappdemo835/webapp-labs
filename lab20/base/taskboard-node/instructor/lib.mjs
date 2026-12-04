// lib.mjs — ตัวช่วยของสคริปต์ผู้สอน: อ่าน token จาก data/tokens.json (ตามชื่อ), ยิงคำขอด้วย fetch
import fs from 'node:fs';
export const BASE = process.argv.find((a) => a.startsWith('http')) ?? process.env.BASE_URL ?? 'http://127.0.0.1:3000';
const tokens = JSON.parse(fs.readFileSync(new URL('../data/tokens.json', import.meta.url), 'utf8'));
export const tok = Object.fromEntries(Object.entries(tokens).map(([v, t]) => [t.name, v]));
export async function call(method, path, { token, body, type = 'application/json', headers = {} } = {}) {
  const h = { Accept: 'application/json', ...headers };
  if (token) h.Authorization = `Bearer ${token}`;
  if (body !== undefined && type) h['Content-Type'] = type;
  const r = await fetch(BASE + path, { method, headers: h, body, redirect: 'manual' });
  const text = await r.text(); let json = null; try { json = JSON.parse(text); } catch { /* ไม่ใช่ JSON */ }
  return { status: r.status, type: (r.headers.get('content-type') ?? '').split(';')[0], json, headers: r.headers };
}
export const report = (rows) => {
  for (const r of rows) console.log(`${r.ok ? 'PASS' : 'FAIL'} ${r.name}${r.detail ? ` :: ${r.detail}` : ''}`);
  const pass = rows.filter((r) => r.ok).length;
  console.log(`== ${pass}/${rows.length} ผ่าน`);
  process.exitCode = pass === rows.length ? 0 : 1;
};
