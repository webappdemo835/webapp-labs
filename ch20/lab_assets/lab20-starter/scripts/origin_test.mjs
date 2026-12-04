// origin_test.mjs — ทดสอบ allowed_origins ของ Reverb ด้วย WebSocket ตรง ๆ (ขั้น 8): Origin ใน allowlist ต่อได้; นอก allowlist / ไม่มี Origin → pusher:error 4009
// ใช้: REVERB_KEY=<key> node origin_test.mjs        (ตั้ง allowed_origins เป็น ['127.0.0.1'] ใน config/reverb.php แล้ว restart Reverb ก่อน — ห้ามใส่พอร์ต)
import WebSocket from 'ws'
const key = process.env.REVERB_KEY
if (!key) { console.error('ตั้ง REVERB_KEY ก่อน'); process.exit(1) }
const url = `ws://127.0.0.1:${process.env.WS_PORT ?? 8090}/app/${key}?protocol=7`
const test = (origin) => new Promise((done) => {
  const ws = new WebSocket(url, { headers: origin ? { Origin: origin } : {} })
  const label = `Origin ${origin ?? '(none)'}`
  ws.on('message', (m) => { console.log(label, '->', String(m).slice(0, 80).replace(/"socket_id[^}]*/, '"socket_id":"…')); ws.close() })
  ws.on('close', (c) => { console.log(label, '-> closed', c); done() })
  ws.on('error', (e) => { console.log(label, '-> error', e.message); done() })
  setTimeout(done, 3000)
})
for (const o of ['http://127.0.0.1:5173', 'https://evil.example', undefined]) await test(o)
process.exit(0)
