import { isProblem } from '../guards.ts'
import { ApiError, abortError, isAbortError } from './errors.ts'
import { endSession, getAuthState, getGeneration, getSessionSignal } from './session.ts'

// ที่อยู่ API: อ่านจาก .env.local (VITE_API_URL) ถ้าไม่มีใช้ค่าเริ่มต้น — ใช้ 127.0.0.1 เสมอ (localhost คนละ site กับ 127.0.0.1)
const BASE = import.meta.env.VITE_API_URL ?? 'http://127.0.0.1:8000'

// เซสชันหมดอายุแล้วคำขอแรกเป็น "เขียน" → 419: ขอ csrf-cookie ใหม่แล้วลองซ้ำ 1 ครั้ง
// ปิดชั่วคราวเมื่อต้องการเห็น 419 จริง (ขั้น 7) แล้วคืนค่า true
const RETRY_ON_419 = true

export interface RequestOptions {
  method?: 'GET' | 'POST' | 'PATCH' | 'DELETE'
  body?: unknown
  signal?: AbortSignal
  // 'end' = ถ้า 401 ขณะล็อกอินอยู่ ให้จบเซสชัน; 'return' = แค่ throw (ฟอร์ม login และ guard จัดการเอง)
  onUnauthorized?: 'end' | 'return'
  allowWhileEnding?: boolean
}

// ค่าของคุกกี้ XSRF-TOKEN (ถูก URL-encode ไว้ จึงต้อง decodeURIComponent)
function readXsrf(): string | null {
  const hit = document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN='))
  return hit ? decodeURIComponent(hit.slice('XSRF-TOKEN='.length)) : null
}

// ขอคุกกี้ XSRF-TOKEN จาก Laravel (ทำเมื่อยังไม่มี หรือ force หลัง 419)
export async function ensureCsrf(signal: AbortSignal, force = false): Promise<void> {
  if (!force && readXsrf() !== null) return
  try {
    const res = await fetch(`${BASE}/sanctum/csrf-cookie`, { credentials: 'include', headers: { Accept: 'application/json' }, signal })
    if (!res.ok) throw new ApiError('http', `HTTP ${res.status}`, res.status)
  } catch (err) {
    if (isAbortError(err) || err instanceof ApiError) throw err
    throw new ApiError('network', 'เชื่อมต่อ API ไม่ได้')
  }
}

function combineSignals(a: AbortSignal | undefined, b: AbortSignal): AbortSignal {
  return a ? AbortSignal.any([a, b]) : b
}

async function readBody(res: Response): Promise<unknown> {
  try {
    return await res.json()
  } catch (err) {
    if (isAbortError(err)) throw err // ยกเลิกระหว่างอ่าน body
    if (!(err instanceof SyntaxError)) throw err
    return null // ไม่ใช่ JSON / ว่าง / HTML
  }
}

// คืน unknown เสมอ: ผู้เรียกต้องตรวจรูปร่างด้วย type guard ก่อนใช้ (ดู requestAs)
// ผลลัพธ์ 4 แบบ: (1) ยกเลิก = โยน AbortError (ไม่ใช่ error ของผู้ใช้)  (2) เครือข่ายล้ม = ApiError('network')
// (3) !res.ok = ApiError('http') จาก problem+json  (4) 2xx แต่รูปร่างไม่ตรง = ApiError('invalid')   (204 ไม่มี body → null)
export async function request(path: string, opts: RequestOptions = {}): Promise<unknown> {
  const { method = 'GET', body, onUnauthorized = 'end' } = opts
  if (getAuthState() === 'ending' && !opts.allowWhileEnding) throw abortError()
  const isWrite = method !== 'GET'
  const generation = getGeneration()
  const signal = combineSignals(opts.signal, getSessionSignal())
  let retried = false
  for (;;) {
    if (isWrite) await ensureCsrf(signal)
    const headers: Record<string, string> = { Accept: 'application/json' }
    if (body !== undefined) headers['Content-Type'] = 'application/json'
    if (isWrite) {
      const xsrf = readXsrf()
      if (xsrf !== null) headers['X-XSRF-TOKEN'] = xsrf // จุดเติม 2/3: header ที่ Laravel ตรวจ
    }
    let res: Response
    try {
      res = await fetch(`${BASE}${path}`, {
        method,
        headers,
        body: body === undefined ? undefined : JSON.stringify(body),
        credentials: 'include', // จุดเติม 3/3: ส่ง/รับคุกกี้ข้าม origin (CORS ต้องอนุญาต credentials ด้วย)
        signal,
      })
    } catch (err) {
      if (isAbortError(err)) throw err
      throw new ApiError('network', 'เชื่อมต่อ API ไม่ได้')
    }
    const parsed = res.status === 204 ? null : await readBody(res)
    // คำตอบของ "ตัวตนเก่า" (สลับผู้ใช้/หมดอายุระหว่างรอ): ทิ้ง ไม่ให้ callback ของเซสชันเก่าทำงาน
    if (generation !== getGeneration()) throw abortError()
    if (res.ok) {
      if (res.status !== 204 && parsed === null) throw new ApiError('invalid', 'คำตอบไม่ใช่ JSON', res.status)
      return parsed
    }
    if (res.status === 419 && isWrite && RETRY_ON_419 && !retried) {
      retried = true
      await ensureCsrf(signal, true)
      continue
    }
    if (res.status === 401 && onUnauthorized === 'end' && getAuthState() === 'authenticated') endSession({ navigate: true })
    const problem = isProblem(parsed) ? parsed : null
    const message = res.status === 419 ? 'ส่งไม่สำเร็จ ลองโหลดหน้าใหม่' : (problem?.title ?? `HTTP ${res.status}`)
    throw new ApiError('http', message, res.status, problem, res.headers.get('Retry-After'))
  }
}

// ตรวจรูปร่างข้อมูลที่ตอบมาด้วย type guard (ไม่ใช้ `as T` — TypeScript ไม่ตรวจข้อมูลตอนรัน)
export async function requestAs<T>(path: string, guard: (x: unknown) => x is T, opts: RequestOptions = {}): Promise<T> {
  const data = await request(path, opts)
  if (!guard(data)) throw new ApiError('invalid', 'รูปแบบข้อมูลที่ตอบมาไม่ตรงสัญญา')
  return data
}
