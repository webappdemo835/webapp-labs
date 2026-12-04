// origin_isolation.mjs — พิสูจน์การแยกช่องส่วนตัวเมื่อ allowed_origins ถูกจำกัดแล้ว (ขั้น 8 และแผนคาบเดียว): ส่ง Origin ที่อยู่ใน allowlist เอง
// ใช้: REVERB_KEY=<key> T2=<โทเค็นผู้ใช้ 2> node origin_isolation.mjs <id ผู้ใช้> <ชื่อตัวแปรโทเค็น เช่น T2> [ok|noorigin|evil]
// ต้องเห็น subscription_succeeded ของช่อง "ก่อน" PATCH แล้วจึงนับเหตุการณ์ — ถ้าถูกปฏิเสธตั้งแต่ handshake ผล 0 เหตุการณ์ไม่พิสูจน์การแยกช่อง
// ตัวแปร: API (ค่าเริ่มต้น http://127.0.0.1:8000) WS_PORT (8090) WINDOW_MS (เวลาฟัง 9000) — ไม่พิมพ์โทเค็น/คีย์
import WebSocket from 'ws';
const [,, uid, tokEnv, mode] = process.argv;               // mode: 'ok' (Origin in allowlist) | 'noorigin' | 'evil'
const API = process.env.API ?? 'http://127.0.0.1:8000', KEY = process.env.REVERB_KEY, TOK = process.env[tokEnv];
const origin = mode === 'noorigin' ? undefined : mode === 'evil' ? 'https://evil.example' : 'http://127.0.0.1:5173';
const ws = new WebSocket(`ws://127.0.0.1:${process.env.WS_PORT ?? 8090}/app/${KEY}?protocol=7`, { headers: origin ? { Origin: origin } : {} });
const log = (...a) => console.log(`[user ${uid} origin=${origin ?? '(none)'}]`, ...a);
let events = 0;
ws.on('message', async (m) => {
  const d = JSON.parse(String(m));
  if (d.event === 'pusher:connection_established') {
    const sid = JSON.parse(d.data).socket_id; const channel = `private-App.Models.User.${uid}`;
    const r = await fetch(`${API}/api/broadcasting/auth`, { method: 'POST', headers: { Authorization: `Bearer ${TOK}`, 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify({ socket_id: sid, channel_name: channel }) });
    if (!r.ok) { log('auth HTTP', r.status); process.exit(3); }
    ws.send(JSON.stringify({ event: 'pusher:subscribe', data: { channel, auth: (await r.json()).auth } }));
  } else if (d.event === 'pusher_internal:subscription_succeeded') { log('subscription_succeeded'); }
  else if (d.event === 'pusher:error') { log('pusher:error', String(d.data).slice(0, 80)); }
  else if (d.event.includes('task.status')) { events++; log('EVENT', d.event, d.data); }
});
ws.on('close', (c) => { log('closed', c, 'events=', events); process.exit(0); });
ws.on('error', (e) => log('error', e.message));
setTimeout(() => { log('window end events=', events); ws.close(); }, Number(process.env.WINDOW_MS ?? 9000));
