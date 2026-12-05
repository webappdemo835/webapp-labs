import { beforeEach, describe, expect, it, vi } from 'vitest'
import { request } from './api.ts'
import { ApiError } from './errors.ts'
import { endSession, markAuthenticated, setNavigator, startIdentity } from './session.ts'

function res(status: number, body?: unknown, headers: Record<string, string> = {}): Response {
  return new Response(body === undefined ? null : JSON.stringify(body), { status, headers: { 'Content-Type': 'application/json', ...headers } })
}
function clearCookie() {
  document.cookie = 'XSRF-TOKEN=; expires=Thu, 01 Jan 1970 00:00:00 GMT; path=/'
}
const problem = (status: number, title: string) => ({ type: 'about:blank', title, status })

beforeEach(() => clearCookie())

describe('request(): 4 ผลลัพธ์ + 204', () => {
  it('เครือข่ายล้ม (TypeError) → ApiError ชนิด network', async () => {
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))
    await expect(request('/api/v1/tasks')).rejects.toMatchObject({ kind: 'network' })
  })
  it('ตอบ 2xx แต่ไม่ใช่ JSON → ApiError ชนิด invalid', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response('<html>', { status: 200 })))
    await expect(request('/api/v1/tasks')).rejects.toMatchObject({ kind: 'invalid' })
  })
  it('204 ไม่มี body → null (ห้ามเรียก .json())', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(null, { status: 204 })))
    await expect(request('/api/v1/auth/logout', { method: 'POST' })).resolves.toBeNull()
  })
  it('!ok → ApiError จาก problem+json (status, problem, Retry-After)', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(res(429, problem(429, 'Too Many Requests'), { 'Retry-After': '59' })))
    const err = await request('/api/v1/tasks').catch((e: unknown) => e)
    expect(err).toBeInstanceOf(ApiError)
    expect(err).toMatchObject({ kind: 'http', status: 429, retryAfter: '59' })
  })
  it('ยกเลิก (AbortSignal) → AbortError ไม่ใช่ ApiError', async () => {
    vi.stubGlobal('fetch', vi.fn((_u: string, init: RequestInit) => new Promise((_r, rej) => init.signal?.addEventListener('abort', () => rej(new DOMException('x', 'AbortError'))))))
    const ctl = new AbortController()
    const p = request('/api/v1/tasks', { signal: ctl.signal })
    ctl.abort()
    await expect(p).rejects.toMatchObject({ name: 'AbortError' })
  })
})

describe('คุกกี้ + CSRF', () => {
  it('GET ไม่ส่ง X-XSRF-TOKEN; ทุกคำขอมี credentials: include', async () => {
    document.cookie = 'XSRF-TOKEN=abc; path=/'
    const f = vi.fn().mockResolvedValue(res(200, { ok: true }))
    vi.stubGlobal('fetch', f)
    await request('/api/v1/tasks')
    const init = f.mock.calls[0][1] as RequestInit
    expect(init.credentials).toBe('include')
    expect((init.headers as Record<string, string>)['X-XSRF-TOKEN']).toBeUndefined()
  })
  it('POST: ถอดรหัส (decodeURIComponent) ค่าคุกกี้ XSRF-TOKEN ใส่ header', async () => {
    document.cookie = 'XSRF-TOKEN=ab%3D%3D; path=/'
    const f = vi.fn().mockResolvedValue(res(200, { ok: true }))
    vi.stubGlobal('fetch', f)
    await request('/api/v1/tasks', { method: 'POST', body: { a: 1 } })
    expect((f.mock.calls[0][1] as RequestInit).headers).toMatchObject({ 'X-XSRF-TOKEN': 'ab==' })
  })
  it('POST ตอนยังไม่มีคุกกี้ → เรียก /sanctum/csrf-cookie ก่อน', async () => {
    const f = vi.fn().mockImplementation(async (url: string) => {
      if (url.endsWith('/sanctum/csrf-cookie')) {
        document.cookie = 'XSRF-TOKEN=fresh; path=/'
        return new Response(null, { status: 204 })
      }
      return res(200, { ok: true })
    })
    vi.stubGlobal('fetch', f)
    await request('/api/v1/tasks', { method: 'POST', body: {} })
    expect(f.mock.calls.map((c) => String(c[0]).replace(/^.*(?=\/(sanctum|api))/, ''))).toEqual(['/sanctum/csrf-cookie', '/api/v1/tasks'])
  })
})

describe('419 (เขียนแล้วเซสชัน/โทเคนหมดอายุ): ลองซ้ำไม่เกิน 1 ครั้ง', () => {
  it('ฟื้นได้: 419 → csrf-cookie ใหม่ → ลองซ้ำ → สำเร็จ', async () => {
    document.cookie = 'XSRF-TOKEN=old; path=/'
    let posts = 0
    const f = vi.fn().mockImplementation(async (url: string) => {
      if (url.endsWith('/sanctum/csrf-cookie')) {
        document.cookie = 'XSRF-TOKEN=new; path=/'
        return new Response(null, { status: 204 })
      }
      return ++posts === 1 ? res(419, problem(419, 'CSRF token mismatch')) : res(200, { ok: true })
    })
    vi.stubGlobal('fetch', f)
    await expect(request('/api/v1/tasks', { method: 'POST', body: {} })).resolves.toEqual({ ok: true })
    expect(f).toHaveBeenCalledTimes(3)
  })
  it('419 ซ้ำ: หยุดที่ 1 ครั้ง ข้อความ "ลองโหลดหน้าใหม่" ไม่วนซ้ำ (fetch รวม 3 ครั้ง)', async () => {
    document.cookie = 'XSRF-TOKEN=old; path=/'
    const f = vi.fn().mockImplementation(async (url: string) => (url.endsWith('/sanctum/csrf-cookie') ? new Response(null, { status: 204 }) : res(419, problem(419, 'x'))))
    vi.stubGlobal('fetch', f)
    await expect(request('/api/v1/tasks', { method: 'POST', body: {} })).rejects.toMatchObject({ status: 419, message: 'ส่งไม่สำเร็จ ลองโหลดหน้าใหม่' })
    expect(f).toHaveBeenCalledTimes(3)
  })
  it('หมดอายุระหว่าง mutation: 419 → ลองซ้ำได้ 401 → จบเซสชัน (ขณะ authenticated) redirect ครั้งเดียว', async () => {
    document.cookie = 'XSRF-TOKEN=old; path=/'
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    let posts = 0
    vi.stubGlobal('fetch', vi.fn().mockImplementation(async (url: string) => (url.endsWith('/sanctum/csrf-cookie') ? new Response(null, { status: 204 }) : ++posts === 1 ? res(419, problem(419, 'x')) : res(401, problem(401, 'Unauthenticated')))))
    await expect(request('/api/v1/tasks', { method: 'POST', body: {} })).rejects.toMatchObject({ status: 401 })
    expect(navigate).toHaveBeenCalledTimes(1)
    expect(navigate).toHaveBeenCalledWith('/login?expired=1')
  })
})

describe('คำตอบของตัวตนเก่า', () => {
  it('ตัวตนเปลี่ยนระหว่างรอ → คำตอบถูกทิ้ง (AbortError) ไม่ปนเข้าตัวตนใหม่', async () => {
    let resolve!: (r: Response) => void
    vi.stubGlobal('fetch', vi.fn(() => new Promise<Response>((r) => (resolve = r))))
    markAuthenticated()
    const p = request('/api/v1/tasks')
    startIdentity() // ตัวตนใหม่ (เช่น login อีกบัญชี) — generation เพิ่ม
    resolve(res(200, { data: 'ของผู้ใช้เก่า' }))
    await expect(p).rejects.toMatchObject({ name: 'AbortError' })
  })
  it('endSession ซ้ำเรียกกี่ครั้งก็เก็บกวาด/redirect ครั้งเดียว (idempotent)', () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    endSession({ navigate: true })
    endSession({ navigate: true })
    endSession({ navigate: true })
    expect(navigate).toHaveBeenCalledTimes(1)
  })
})
