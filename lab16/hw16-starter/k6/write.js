// k6 เส้นทางเขียนที่ทำซ้ำได้และฟื้นสภาพได้: POST แล้ว DELETE ในรอบเดียวกัน (ฐาน scratch เท่านั้น)
// DELETE เป็น admin เท่านั้น (Policy) → ใช้ token ของผู้ดูแล: $env:K6_TOKEN = Read-Host 'admin token'
// ชื่องาน k6-<RUN_ID>-<VU>-<ITER>; RUN_ID เฉพาะรอบ: $env:RUN_ID = (Get-Date -Format 'yyyyMMddHHmmss')
// MODE=skipdelete = รอบควบคุมจำลอง DELETE ล้ม → leftover_tasks > 0 และ exit 99
import http from 'k6/http'
import { check, sleep } from 'k6'
import { Counter } from 'k6/metrics'

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000'
const RUN = __ENV.RUN_ID
if (!RUN) throw new Error('ต้องตั้ง RUN_ID')
if (!__ENV.K6_TOKEN) throw new Error('ต้องตั้ง K6_TOKEN (token ของ admin)')
const SKIP = __ENV.MODE === 'skipdelete'
const leftover = new Counter('leftover_tasks')
const H = { Authorization: `Bearer ${__ENV.K6_TOKEN}`, Accept: 'application/json', 'Content-Type': 'application/json' }

export const options = {
  scenarios: { write: { executor: 'constant-vus', vus: 2, duration: '8s', gracefulStop: '3s' } },
  setupTimeout: '5s',
  teardownTimeout: '8s',
  thresholds: {
    'http_req_duration{op:create}': ['p(95)<800'], // แยก metric ต่อ operation
    'http_req_duration{op:delete}': ['p(95)<800'],
    http_req_failed: ['rate<0.01'],
    'checks{kind:write}': ['rate==1'], // ความถูกต้องตามสัญญา (201/204)
    leftover_tasks: ['count==0'], // ผลเก็บกวาด: ไม่มีงานของรอบนี้เหลือ
  },
}

export default function () {
  const title = `k6-${RUN}-${__VU}-${__ITER}`
  const c = http.post(`${BASE}/api/v1/tasks`, JSON.stringify({ project_id: 1, title }), { headers: H, tags: { op: 'create', kind: 'write' } })
  const ok = check(c, { 'create 201': (x) => x.status === 201 }, { kind: 'write' })
  if (ok && !SKIP) {
    const d = http.del(`${BASE}/api/v1/tasks/${c.json('data.id')}`, null, { headers: H, tags: { op: 'delete', kind: 'write' } })
    check(d, { 'delete 204': (x) => x.status === 204 }, { kind: 'write' })
  }
  sleep(0.5)
}

export function teardown() {
  // ตรวจจากรายการจริงของ API ทุกหน้า (per_page สูงสุด 50) ว่าไม่มีงานของรอบนี้เหลือ
  let left = 0
  for (let page = 1; page <= 20; page++) {
    const r = http.get(`${BASE}/api/v1/tasks?per_page=50&page=${page}`, { headers: H, tags: { op: 'verify' } })
    const rows = r.json('data') || []
    left += rows.filter((t) => t.title.startsWith(`k6-${RUN}-`)).length
    if (rows.length < 50) break
  }
  leftover.add(left)
  console.log(`เหลืองานทดสอบของรอบ ${RUN} = ${left}`)
}
