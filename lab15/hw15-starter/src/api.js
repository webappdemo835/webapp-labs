import { isProblem } from './guards.js'

// ที่อยู่ API: อ่านจาก .env.local (VITE_API_URL) ถ้าไม่มีใช้ค่าเริ่มต้น
const BASE = import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000'

// ข้อผิดพลาดจาก API: เก็บรหัสสถานะ, ตัวปัญหา (problem+json) และค่า Retry-After
export class ApiError extends Error {
  constructor(message, status, problem, retryAfter) {
    super(message)
    this.status = status
    this.problem = problem
    this.retryAfter = retryAfter
  }
}

// คำตอบที่ได้รับสำเร็จ (2xx) แต่รูปแบบไม่ตรงสัญญา: ไม่ใช่ JSON หรือไม่ผ่าน guard
// ไม่ใช่ ApiError เพราะเซิร์ฟเวอร์ไม่ได้ส่งรหัสข้อผิดพลาดมา จึงไม่มี status ให้อ้าง
export class InvalidResponseError extends Error {}

// GET JSON พร้อม Bearer token; คืนค่าที่ยังไม่ผ่านการตรวจรูปร่าง (ผู้เรียกต้องตรวจด้วย guard)
export async function request(path, token, signal) {
  const res = await fetch(`${BASE}${path}`, {
    headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
    signal,
  })
  let body // undefined = อ่านเป็น JSON ไม่ได้ (null ที่แปลงสำเร็จเป็นค่า JSON ปกติ ให้ guard ตัดสิน)
  try {
    body = await res.json()
  } catch (err) {
    if (!(err instanceof SyntaxError)) throw err // abort หรืออ่าน body ไม่ได้: ส่งต่อตามเดิม
    body = undefined // ไม่ใช่ JSON / ว่าง / HTML
  }
  if (!res.ok) {
    const problem = isProblem(body) ? body : null
    throw new ApiError(problem?.title ?? `HTTP ${res.status}`, res.status, problem, res.headers.get('Retry-After'))
  }
  if (body === undefined) throw new InvalidResponseError('คำตอบไม่ใช่ JSON')
  return body
}

// แปลงข้อผิดพลาดเป็นข้อความสำหรับผู้ใช้ (ไม่แสดงคำตอบดิบหรือ stack)
export function describeError(err) {
  if (err instanceof ApiError) return `${err.status} ${err.problem?.detail ?? err.message}`
  if (err instanceof InvalidResponseError) return err.message
  if (err instanceof TypeError) return 'เชื่อมต่อ API ไม่ได้'
  return 'เกิดข้อผิดพลาดที่ไม่คาดคิด'
}
