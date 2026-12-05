import { isProblem } from './guards.js'

// ที่อยู่ API: อ่านจาก .env.local (VITE_API_URL) ถ้าไม่มีใช้ค่าเริ่มต้น
const BASE = import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000'

// ข้อผิดพลาดจาก API: เก็บรหัสสถานะ, ตัวปัญหา (problem+json) และค่า Retry-After (แจกให้ครบ)
export class ApiError extends Error {
  constructor(message, status, problem, retryAfter) {
    super(message)
    this.status = status
    this.problem = problem
    this.retryAfter = retryAfter
  }
}

// คำตอบที่ได้รับสำเร็จ (2xx) แต่รูปแบบไม่ตรงสัญญา: ไม่ใช่ JSON หรือไม่ผ่าน guard
// ไม่ใช่ ApiError เพราะเซิร์ฟเวอร์ไม่ได้ส่งรหัสข้อผิดพลาดมา จึงไม่มี status ให้อ้าง (แจกให้ครบ)
export class InvalidResponseError extends Error {}

// ส่วน C ขั้น 17: เติมส่วนที่ว่างของ request (ส่วน fetch แจกให้แล้ว)
export async function request(path, token, signal) {
  const res = await fetch(`${BASE}${path}`, {
    headers: { Accept: 'application/json', Authorization: `Bearer ${token}` },
    signal,
  })
  // TODO 1: อ่านตัว JSON อย่างปลอดภัย: try { body = await res.json() } catch (err) { ... }
  //         ถ้า err ไม่ใช่ SyntaxError ให้ throw err ต่อ (abort / อ่าน body ไม่ได้) ไม่เช่นนั้น body = undefined (ใช้ undefined บอกว่าอ่านเป็น JSON ไม่ได้ เพราะ JSON ที่เป็น null เป็นค่าปกติ)
  // TODO 2: ถ้า !res.ok: ตรวจ body ด้วย isProblem แล้ว throw new ApiError(ข้อความ, res.status, problem, res.headers.get('Retry-After'))
  // TODO 3: ถ้า body เป็น undefined ทั้งที่ 2xx: throw new InvalidResponseError('คำตอบไม่ใช่ JSON')
  void isProblem
  return res.json()
}

// แปลงข้อผิดพลาดเป็นข้อความสำหรับผู้ใช้ (แจกให้ครบ ไม่แสดงคำตอบดิบหรือ stack)
export function describeError(err) {
  if (err instanceof ApiError) return `${err.status} ${err.problem?.detail ?? err.message}`
  if (err instanceof InvalidResponseError) return err.message
  if (err instanceof TypeError) return 'เชื่อมต่อ API ไม่ได้'
  return 'เกิดข้อผิดพลาดที่ไม่คาดคิด'
}
