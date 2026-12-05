// k6 ทดสอบโหลดเส้นทางอ่าน: GET /api/v1/tasks ด้วย Bearer token (ไม่ใช้เซสชันคุกกี้: k6 ล้าง cookie jar ทุก iteration)
// รัน (PowerShell):  $env:K6_TOKEN = Read-Host 'token';  $env:BASE_URL = 'http://127.0.0.1:8000'
//                    & "$env:USERPROFILE\tools\k6\k6.exe" run .\k6\load.js ;  Remove-Item Env:K6_TOKEN
// เป้าหมายเฉพาะเซิร์ฟเวอร์ของตนเองบนเครื่องนี้ (ห้ามยิงเครื่องผู้อื่น/เว็บสาธารณะ); php artisan serve ไม่ใช่ตัวแทนโปรดักชัน
import http from 'k6/http'
import { check, sleep } from 'k6'

const BASE = __ENV.BASE_URL || 'http://127.0.0.1:8000'
const TOKEN = __ENV.K6_TOKEN
if (!TOKEN) throw new Error('ต้องตั้ง K6_TOKEN (Bearer token ของผู้ใช้สาธิต)')
// MODE=wrongdata: รอบควบคุม "HTTP 200 แต่ข้อมูลไม่ตรงสัญญา" (เช็กจำนวนที่ผิดจงใจ) — ต้องล้มด้วย exit 99
const WRONG = __ENV.MODE === 'wrongdata'
// จำนวนงานตั้งต้นของฐานสาธิตหลัง reset-db = 10 (ค่าที่ "ตกลงไว้" กับ API); ฐานอื่นตั้ง EXPECT_TOTAL เอง
const EXPECTED_TOTAL = WRONG ? 999 : Number(__ENV.EXPECT_TOTAL || 10)

export const options = {
  scenarios: { read: { executor: 'constant-vus', vus: 5, duration: '15s', gracefulStop: '3s' } },
  setupTimeout: '5s',
  teardownTimeout: '5s',
  // 3 กลุ่ม: (1) latency  (2) ความล้มเหลวระดับ HTTP  (3) ความถูกต้องของข้อมูลตามสัญญา (checks)
  thresholds: {
    http_req_duration: [`p(95)<${__ENV.P95_MS || 800}`], // P95_MS=1 = รอบควบคุมที่ threshold latency ต้องไม่ผ่าน
    http_req_failed: ['rate<0.01'],
    checks: ['rate==1'],
  },
}

const STATUSES = ['todo', 'doing', 'done']

// อ่าน JSON อย่างปลอดภัย: อ่านไม่ได้คืน null แล้ว check ล้มอย่างเปิดเผย (ไม่โยนข้อยกเว้นจน iteration จบกลางทาง)
function readJson(r) {
  try {
    return r.json()
  } catch (_err) {
    return null
  }
}

export default function () {
  const res = http.get(`${BASE}/api/v1/tasks`, { headers: { Authorization: `Bearer ${TOKEN}`, Accept: 'application/json' } })
  // check() คืน boolean และไม่โยนข้อยกเว้น — ล้มแล้ว iteration ไปต่อ; threshold ข้างบนคือสิ่งที่ทำให้ k6 จบแบบล้ม
  check(res, {
    'status 200': (r) => r.status === 200,
    'ข้อมูลตรงสัญญา: data เป็นอาร์เรย์ และทุกงานมี id/title/status ที่ถูกต้อง': (r) => {
      const body = readJson(r)
      return body !== null && Array.isArray(body.data) && body.data.length > 0 && body.data.every((t) => t !== null && typeof t === 'object' && Number.isInteger(t.id) && typeof t.title === 'string' && STATUSES.includes(t.status))
    },
    'meta.total ตรงกับที่ตกลงไว้': (r) => {
      const body = readJson(r)
      return body !== null && Number.isInteger(body.meta?.total) && body.meta.total === EXPECTED_TOTAL
    },
  })
  sleep(0.3) // pacing: ไม่ยิงถี่เกินไปจนชนด่าน rate limit (baseline ตั้ง RATE_LIMIT_API=1000)
}
