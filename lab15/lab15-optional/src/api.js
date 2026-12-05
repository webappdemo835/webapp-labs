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

// ส่งคำขอพร้อม Bearer token; คืนค่าที่ยังไม่ผ่านการตรวจรูปร่าง (ผู้เรียกต้องตรวจด้วย guard)
// ใช้ได้ทั้ง GET (ไม่มี body) และ POST/PATCH (ส่ง JSON): header ที่ส่งมีแค่ 3 ตัวที่ CORS ของ Laravel อนุญาต
export async function sendJson(method, path, token, body, signal) {
  const headers = { Accept: 'application/json', Authorization: `Bearer ${token}` }
  if (body !== undefined) headers['Content-Type'] = 'application/json'
  const res = await fetch(`${BASE}${path}`, {
    method,
    headers,
    body: body === undefined ? undefined : JSON.stringify(body),
    signal,
  })
  let data // undefined = อ่านเป็น JSON ไม่ได้ (null ที่แปลงสำเร็จเป็นค่า JSON ปกติ ให้ guard ตัดสิน)
  try {
    data = await res.json()
  } catch (err) {
    if (!(err instanceof SyntaxError)) throw err // abort หรืออ่าน body ไม่ได้: ส่งต่อตามเดิม
    data = undefined // ไม่ใช่ JSON / ว่าง / HTML
  }
  if (!res.ok) {
    const problem = isProblem(data) ? data : null
    throw new ApiError(problem?.title ?? `HTTP ${res.status}`, res.status, problem, res.headers.get('Retry-After'))
  }
  if (data === undefined) throw new InvalidResponseError('คำตอบไม่ใช่ JSON')
  return data
}

export function request(path, token, signal) {
  return sendJson('GET', path, token, undefined, signal)
}

// Retry-After เป็นจำนวนวินาที หรือวันที่แบบ HTTP-date -> วินาทีที่เหลือ; ไม่มี/ผิดรูป -> null
export function retryAfterSeconds(value) {
  if (value === null || value === '') return null
  if (/^\d+$/.test(value)) return Number(value)
  const at = Date.parse(value)
  if (Number.isNaN(at)) return null
  return Math.max(0, Math.ceil((at - Date.now()) / 1000))
}

// แปลงข้อผิดพลาดเป็นข้อความสำหรับผู้ใช้ (ไม่แสดงคำตอบดิบหรือ stack)
export function describeError(err) {
  if (err instanceof ApiError) {
    if (err.status === 429) {
      const seconds = retryAfterSeconds(err.retryAfter)
      return seconds === null ? '429 ยิงถี่เกินไป ลองใหม่ภายหลัง' : `429 ยิงถี่เกินไป ลองใหม่ในอีก ${seconds} วินาที`
    }
    return `${err.status} ${err.problem?.detail ?? err.message}`
  }
  if (err instanceof InvalidResponseError) return err.message
  if (err instanceof TypeError) return 'เชื่อมต่อ API ไม่ได้'
  return 'เกิดข้อผิดพลาดที่ไม่คาดคิด'
}
