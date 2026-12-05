import { redirect } from 'react-router'
import { beforeEach, describe, expect, it, vi } from 'vitest'
import { queryClient } from './queryClient.ts'
import { queryKeys } from './queries.ts'
import { getAuthState, getGeneration, markAuthenticated, setNavigator, signOut } from './session.ts'
import { request } from './api.ts'
import { requireSession } from '../routes/authMiddleware.ts'

const problem401 = JSON.stringify({ type: 'about:blank', title: 'Unauthenticated.', status: 401 })
const unauthorized = () => new Response(problem401, { status: 401, headers: { 'Content-Type': 'application/problem+json' } })
const user = { id: 2, name: 'สมหญิง', email: 'somying@example.com', role: 'member' }
const ok = (body: unknown) => new Response(JSON.stringify(body), { status: 200, headers: { 'Content-Type': 'application/json' } })
const args = (url: string) => ({ request: new Request(url), params: {}, context: {}, unstable_pattern: '' }) as unknown as Parameters<typeof requireSession>[0]
const next = vi.fn()

async function guard(url: string) {
  return Promise.resolve(requireSession(args(url), next)).then(
    () => 'pass',
    (e: unknown) => (e instanceof Response ? `redirect ${e.headers.get('Location')}` : `error ${(e as Error).message}`),
  )
}

beforeEach(() => {
  queryClient.clear()
})

describe('เครื่องสถานะเซสชัน (authState) — 8 เคสของ BRIEF', () => {
  it('1) เข้า /tasks ครั้งแรกตอนไม่ล็อกอิน (unknown) → redirect เงียบ ไม่มีข้อความหมดอายุ ไม่เก็บกวาด', async () => {
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(unauthorized()))
    expect(await guard('http://x/tasks')).toBe('redirect /login?next=%2Ftasks')
    expect(getAuthState()).toBe('anonymous')
  })

  it('2) login ผิด (401 จาก /auth/login) → ไม่แตะ authState และไม่ redirect', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    vi.stubGlobal('fetch', vi.fn().mockImplementation(async (u: string) => (u.endsWith('/sanctum/csrf-cookie') ? new Response(null, { status: 204 }) : unauthorized())))
    await expect(request('/api/v1/auth/login', { method: 'POST', body: {}, onUnauthorized: 'return' })).rejects.toMatchObject({ status: 401 })
    expect(getAuthState()).toBe('unknown')
    expect(navigate).not.toHaveBeenCalled()
  })

  it('3) หมดอายุกลางงาน (authenticated แล้วได้ 401) → เก็บกวาดครั้งเดียว + redirect ครั้งเดียว + cache ถูกล้าง', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    queryClient.setQueryData(queryKeys.me, user)
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(unauthorized()))
    await expect(request('/api/v1/tasks')).rejects.toMatchObject({ status: 401 })
    expect(getAuthState()).toBe('anonymous')
    expect(queryClient.getQueryData(queryKeys.me)).toBeUndefined()
    expect(navigate).toHaveBeenCalledTimes(1)
  })

  it('4+5) รีเฟรช/แท็บใหม่ → guard ได้ me → authenticated แม้ generation = 0 → หมดอายุ → ยังเก็บกวาดได้', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    vi.stubGlobal('fetch', vi.fn().mockResolvedValueOnce(ok(user)).mockResolvedValue(unauthorized()))
    expect(await guard('http://x/tasks')).toBe('pass')
    expect(getAuthState()).toBe('authenticated')
    expect(getGeneration()).toBe(0) // ตัวนับ = 0 แต่ไม่ใช่ตัวตัดสิน
    await expect(request('/api/v1/tasks')).rejects.toMatchObject({ status: 401 })
    expect(getAuthState()).toBe('anonymous')
    expect(navigate).toHaveBeenCalledTimes(1)
  })

  it('6) guard เจอ 401 หลังเคยล็อกอิน → เก็บกวาด 1 ครั้ง + redirect รวม 1 ครั้ง (endSession ไม่ navigate เอง)', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(unauthorized()))
    expect(await guard('http://x/tasks')).toBe('redirect /login?expired=1&next=%2Ftasks')
    expect(getAuthState()).toBe('anonymous')
    expect(navigate).not.toHaveBeenCalled()
  })

  it('7) network ล้ม / 500 ใน guard → ไม่ redirect ไม่เก็บกวาด สถานะเดิม (ส่งต่อให้ errorElement)', async () => {
    markAuthenticated()
    vi.stubGlobal('fetch', vi.fn().mockResolvedValue(new Response(JSON.stringify({ type: 'about:blank', title: 'Server Error', status: 500 }), { status: 500 })))
    expect(await guard('http://x/tasks')).toMatch(/^error /)
    expect(getAuthState()).toBe('authenticated')
    queryClient.clear()
    vi.stubGlobal('fetch', vi.fn().mockRejectedValue(new TypeError('Failed to fetch')))
    expect(await guard('http://x/tasks')).toMatch(/^error /)
    expect(getAuthState()).toBe('authenticated')
  })

  it('8) 3 คำขอ 401 พร้อมกัน → เก็บกวาด/redirect ครั้งเดียว', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    vi.stubGlobal('fetch', vi.fn().mockImplementation(async () => unauthorized()))
    await Promise.allSettled([request('/api/v1/tasks'), request('/api/v1/tasks?status=todo'), request('/api/v1/auth/me')])
    expect(navigate).toHaveBeenCalledTimes(1)
  })
})

describe('ออกจากระบบ', () => {
  it('signOut: abort คำขอค้าง → ส่ง logout (รอให้เสร็จ) → เก็บกวาด → redirect /login; ไม่เรียก cancelQueries', async () => {
    const navigate = vi.fn()
    setNavigator(navigate)
    markAuthenticated()
    queryClient.setQueryData(queryKeys.me, user)
    const logout = vi.fn().mockResolvedValue(null)
    const cancel = vi.spyOn(queryClient, 'cancelQueries')
    await signOut(logout)
    expect(logout).toHaveBeenCalledTimes(1)
    expect(getAuthState()).toBe('anonymous')
    expect(queryClient.getQueryData(queryKeys.me)).toBeUndefined()
    expect(navigate).toHaveBeenCalledWith('/login')
    expect(cancel).not.toHaveBeenCalled()
    void redirect
  })
})
