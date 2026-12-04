// echo_client.mjs — ไคลเอนต์ Echo ใน Node (ขั้น 6): ใช้ตรวจว่า Reverb รับสมัครช่องส่วนตัวได้ และผู้ใช้ 3 ขอช่องของผู้ใช้ 2 ไม่ได้ (403)
// ใช้: node echo_client.mjs <id ผู้ใช้เจ้าของโทเค็น> <id ช่องที่ขอ>     ตัวแปร: REVERB_KEY, TOKEN (Bearer ของผู้ใช้เจ้าของโทเค็น), API (ค่าเริ่มต้น http://127.0.0.1:8000), WS_PORT (8090)
// ข้อจำกัดของขั้นนี้: ไคลเอนต์ Node ไม่ส่ง Origin จึงใช้ได้เฉพาะตอน allowed_origins ยังเป็น ['*'] (ก่อนขั้น 8) — หลังเปลี่ยนใช้ origin_isolation.mjs
// ใน Node ล้วน Echo หา Pusher จาก globalThis ไม่เจอ → ต้องส่ง client: new Pusher(...) เอง (ในเบราว์เซอร์ใช้ window.Pusher)
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

const [, , tokenUser = '2', channelUser = tokenUser] = process.argv
const key = process.env.REVERB_KEY, token = process.env.TOKEN
if (!key || !token) { console.error('ตั้ง REVERB_KEY และ TOKEN ก่อน (ไม่แสดงค่า)'); process.exit(1) }
const api = process.env.API ?? 'http://127.0.0.1:8000'
// GitHub Codespaces (พอร์ตที่ forward เป็น https/wss): ตั้ง WS_HOST=<ชื่อ>-8090.app.github.dev WS_TLS=1 (พอร์ต 443); ค่าเริ่มต้นเหมือนเดิม
const tls = process.env.WS_TLS === '1'
const opts = {
  wsHost: process.env.WS_HOST ?? '127.0.0.1', wsPort: Number(process.env.WS_PORT ?? (tls ? 443 : 8090)), wssPort: Number(process.env.WS_PORT ?? 443),
  forceTLS: tls, enabledTransports: ['ws'], cluster: 'mt1', disableStats: true, // 'ws' ครอบคลุม wss เมื่อ forceTLS=true
  channelAuthorization: { endpoint: `${api}/api/broadcasting/auth`, headers: { Authorization: `Bearer ${token}`, Accept: 'application/json' } },
}
const echo = new Echo({ broadcaster: 'reverb', key, ...opts, authEndpoint: opts.channelAuthorization.endpoint, auth: { headers: opts.channelAuthorization.headers }, client: new Pusher(key, opts) })
const ch = echo.private(`App.Models.User.${channelUser}`)
ch.subscribed(() => console.log(`SUBSCRIBED private-App.Models.User.${channelUser} (โทเค็นของผู้ใช้ ${tokenUser})`))
ch.error((e) => { console.log(`SUB ERROR ${JSON.stringify(e).slice(0, 120)}`); process.exit(3) })
ch.listen('.task.status.changed', (e) => { console.log('RECV', JSON.stringify(e)); echo.disconnect(); process.exit(0) })
setTimeout(() => { console.log('TIMEOUT (ไม่ได้รับเหตุการณ์ใน', process.env.WAIT_S ?? 12, 'วินาที)'); process.exit(2) }, Number(process.env.WAIT_S ?? 12) * 1000)
