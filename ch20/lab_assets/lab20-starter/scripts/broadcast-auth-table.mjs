// broadcast-auth-table.mjs — ตาราง 401 / 200 / 403 ของ POST /api/broadcasting/auth ทั้งแบบ Bearer และคุกกี้ SPA (ขั้น 4)
// ใช้: PW_PASSWORD=<รหัสสาธิต> T2=<โทเค็นผู้ใช้ 2> node broadcast-auth-table.mjs      ตัวแปร: API (http://127.0.0.1:8000) ORIGIN (http://127.0.0.1:5173)
// socket_id ที่ใช้เป็นค่าตัวอย่าง (ตรวจสิทธิ์ช่องเท่านั้น ไม่ได้ต่อ WebSocket จริง); ไม่พิมพ์โทเค็น/คุกกี้
const API = process.env.API ?? 'http://127.0.0.1:8000', ORIGIN = process.env.ORIGIN ?? 'http://127.0.0.1:5173'
const T2 = process.env.T2, PW = process.env.PW_PASSWORD
if (!T2 || !PW) { console.error('ตั้ง T2 และ PW_PASSWORD ก่อน'); process.exit(1) }
const rows = []
const post = async (headers, channel) => (await fetch(`${API}/api/broadcasting/auth`, { method: 'POST', headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...headers }, body: JSON.stringify({ socket_id: '123.456', channel_name: channel }) })).status
const add = (mode, what, got, want) => { rows.push({ mode, what, got, want, ok: got === want }) }
// Bearer
add('Bearer', 'ไม่มีโทเค็น', await post({}, 'private-App.Models.User.2'), 401)
add('Bearer', 'โทเค็นผู้ใช้ 2 + ช่องผู้ใช้ 2', await post({ Authorization: `Bearer ${T2}` }, 'private-App.Models.User.2'), 200)
add('Bearer', 'โทเค็นผู้ใช้ 2 + ช่องผู้ใช้ 3', await post({ Authorization: `Bearer ${T2}` }, 'private-App.Models.User.3'), 403)
// คุกกี้ SPA (ผู้ใช้ 2 = somying)
const jar = new Map()
const take = (res) => { for (const c of res.headers.getSetCookie()) { const [kv] = c.split(';'); const i = kv.indexOf('='); jar.set(kv.slice(0, i), kv.slice(i + 1)) } }
const cookie = () => [...jar].map(([k, v]) => `${k}=${v}`).join('; ')
const xsrf = () => decodeURIComponent(jar.get('XSRF-TOKEN') ?? '')
take(await fetch(`${API}/sanctum/csrf-cookie`, { headers: { Origin: ORIGIN, Accept: 'application/json' } }))
const lg = await fetch(`${API}/api/v1/auth/login`, { method: 'POST', headers: { Origin: ORIGIN, Accept: 'application/json', 'Content-Type': 'application/json', Cookie: cookie(), 'X-XSRF-TOKEN': xsrf() }, body: JSON.stringify({ email: 'somying@example.com', password: PW }) })
take(lg)
const spa = (extra, ch) => post({ Origin: ORIGIN, Cookie: cookie(), ...extra }, ch)
add('คุกกี้ SPA', 'ล็อกอินสำเร็จ (ผู้ใช้ 2)', lg.status, 200)
add('คุกกี้ SPA', 'ไม่มี Origin ไม่มีคุกกี้ (ไม่ใช่คำขอแบบ SPA)', await post({}, 'private-App.Models.User.2'), 401)
add('คุกกี้ SPA', 'Origin ของ SPA แต่ไม่มีคุกกี้/XSRF (CSRF ตรวจก่อน)', await post({ Origin: ORIGIN }, 'private-App.Models.User.2'), 419)
add('คุกกี้ SPA', 'ผู้ใช้ 2 + ช่องผู้ใช้ 2', await spa({ 'X-XSRF-TOKEN': xsrf() }, 'private-App.Models.User.2'), 200)
add('คุกกี้ SPA', 'ผู้ใช้ 2 + ช่องผู้ใช้ 3', await spa({ 'X-XSRF-TOKEN': xsrf() }, 'private-App.Models.User.3'), 403)
add('คุกกี้ SPA', 'ไม่มี X-XSRF-TOKEN', await spa({}, 'private-App.Models.User.2'), 419)
let bad = 0
for (const r of rows) { console.log(`${r.ok ? 'PASS' : 'FAIL'}  ${r.mode.padEnd(11)} ${r.what.padEnd(50)} = ${r.got} (ต้องได้ ${r.want})`); bad += r.ok ? 0 : 1 }
console.log(bad ? `BROADCAST-AUTH FAILED (${bad})` : 'BROADCAST-AUTH OK')
process.exit(bad ? 1 : 0)
