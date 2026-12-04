import { execFileSync } from 'node:child_process'
import { expect, test, type Browser, type BrowserContext, type Page } from '@playwright/test'
import { ADMIN, API, MEMBER, OTHER_MEMBER, PASSWORD, WEB } from './env.ts'

// Lab 20 ขั้น 8: ผู้ใช้ 3 คนใน 3 browser context (= 3 กระปุกคุกกี้ เหมือน 3 โปรไฟล์) — โหมดยืนยันตัวตนเดียว = คุกกี้ SPA
// เงื่อนไขก่อนรัน: laravel(8000) + reverb(8090) + vite dev/preview(5173) ทำงาน; รัน `composer reset-db` แล้ว (งาน 5 = todo ของสมหญิง, งาน 3 = todo ของสมศักดิ์)
// ตัวแปร: PW_PASSWORD (รหัสสาธิต), LAB20_CTL (พาธ lab20-ctl.mjs) สำหรับขั้นหยุด/เริ่ม Reverb
const CTL = process.env.LAB20_CTL ?? '../scripts/lab20-ctl.mjs'
const ctl = (...a: string[]) => execFileSync(process.execPath, [CTL, ...a], { encoding: 'utf8', env: process.env }).trim()
const mask = (s: string) => s.replace(/\\?"auth\\?":\\?"[^"\\]*\\?"/g, '"auth":"<masked>"')

interface Agent { ctx: BrowserContext; page: Page; frames: string[]; wsOpen: number; wsTotal: number; wsClosed: number; authCodes: number[] }

async function agent(browser: Browser, email: string): Promise<Agent> {
  const ctx = await browser.newContext()
  const page = await ctx.newPage()
  const a: Agent = { ctx, page, frames: [], wsOpen: 0, wsTotal: 0, wsClosed: 0, authCodes: [] }
  page.on('websocket', (ws) => {
    if (!ws.url().includes(':8090')) return // ไม่นับ WebSocket HMR ของ Vite
    a.wsTotal++; a.wsOpen++
    ws.on('close', () => { a.wsOpen--; a.wsClosed++ })
    ws.on('framereceived', (f) => a.frames.push('<- ' + mask(String(f.payload))))
    ws.on('framesent', (f) => a.frames.push('-> ' + mask(String(f.payload))))
  })
  page.on('response', (r) => { if (r.url().includes('/api/broadcasting/auth')) a.authCodes.push(r.status()) })
  await login(page, email)
  return a
}
async function login(page: Page, email: string) {
  await page.goto(`${WEB}/login`)
  await page.getByLabel('อีเมล').fill(email)
  await page.getByLabel('รหัสผ่าน').fill(PASSWORD)
  await page.getByRole('button', { name: 'เข้าสู่ระบบ' }).click()
  await page.waitForURL('**/tasks')
}
const me = (page: Page) => page.evaluate(async (api) => (await (await fetch(`${api}/api/v1/auth/me`, { credentials: 'include' })).json()) as { id?: number; data?: { id: number } }, API).then((j) => j.id ?? j.data?.id)
const subscribed = (a: Agent) => a.frames.filter((f) => f.startsWith('->') && f.includes('pusher:subscribe')).map((f) => /private-App\.Models\.User\.\d+/.exec(f)?.[0])
const eventFrames = (a: Agent) => a.frames.filter((f) => f.startsWith('<-') && f.includes('task.status.changed'))
const authProbe = (page: Page, channel: string, withXsrf: boolean) => page.evaluate(async ([api, ch, x]) => {
  const xs = decodeURIComponent((document.cookie.split('; ').find((c) => c.startsWith('XSRF-TOKEN=')) ?? '').slice(11))
  const headers: Record<string, string> = { 'Content-Type': 'application/json', Accept: 'application/json' }
  if (x === '1') headers['X-XSRF-TOKEN'] = xs
  return (await fetch(`${api}/api/broadcasting/auth`, { method: 'POST', credentials: 'include', headers, body: JSON.stringify({ socket_id: '123.456', channel_name: ch }) })).status
}, [API, channel, withXsrf ? '1' : '0'])

test.describe.serial('Lab 20: real-time หลายผู้ใช้ (คุกกี้ SPA)', () => {
  let A: Agent, B: Agent, C: Agent
  test.beforeAll(async ({ browser }) => {
    A = await agent(browser, ADMIN.email); B = await agent(browser, MEMBER.email); C = await agent(browser, OTHER_MEMBER.email)
    // รอจนผู้รับสมัครช่องสำเร็จ (ไม่เดาด้วยเวลา: Windows + Edge รอบแรก vite ยัง optimize dependency อาจช้ากว่า 2.5 วินาที)
    await expect.poll(() => [B, C].every((a) => a.frames.some((f) => f.includes('pusher_internal:subscription_succeeded'))), { timeout: 30_000 }).toBe(true)
    await new Promise((r) => setTimeout(r, 500))
  })
  test.afterAll(async () => { await Promise.all([A, B, C].map((a) => a?.ctx.close())) })

  test('ก่อนทดลอง: ทั้งสามผู้ใช้ล็อกอินเป็นคนละ id และสมัครช่องของตัวเองสำเร็จ', async () => {
    expect([await me(A.page), await me(B.page), await me(C.page)]).toEqual([1, 2, 3])
    await expect(A.page.locator('#status-5')).toHaveValue('todo') // ถ้าไม่ใช่ todo: รัน composer reset-db
    for (const [a, id] of [[B, 2], [C, 3]] as const) {
      expect(a.authCodes).toContain(200)
      expect(a.frames.some((f) => f.includes('pusher_internal:subscription_succeeded'))).toBe(true)
      expect(subscribed(a)).toEqual([`private-App.Models.User.${id}`])
    }
  })

  test('สมชายเปลี่ยนสถานะงานของสมหญิง → สมหญิง 1 toast + 1 เหตุการณ์, สมศักดิ์ 0', async () => {
    const toastB = B.page.getByText('งาน #5 เปลี่ยนสถานะเป็น')
    await A.page.locator('#status-5').selectOption('doing')
    await expect(toastB).toHaveCount(1, { timeout: 10_000 })
    await B.page.waitForTimeout(1500)
    await expect(toastB).toHaveCount(1) // ไม่มี toast ซ้ำ
    await expect(B.page.locator('#status-5')).toHaveValue('doing') // invalidateQueries ดึงสถานะจริงจาก API
    expect(eventFrames(B)).toHaveLength(1)
    expect(eventFrames(C)).toHaveLength(0)
    await expect(C.page.getByText('งาน #5 เปลี่ยนสถานะเป็น')).toHaveCount(0)
    expect(B.wsOpen).toBe(1) // StrictMode (dev) ติดตั้ง 2 ครั้ง: ครั้งแรกถูกปิด เหลือเปิดอยู่ 1
  })

  test('ขอสิทธิ์ช่องข้ามผู้ใช้ = 403, ไม่มี X-XSRF-TOKEN = 419', async () => {
    expect(await authProbe(C.page, 'private-App.Models.User.3', true)).toBe(200)
    expect(await authProbe(C.page, 'private-App.Models.User.2', true)).toBe(403)
    expect(await authProbe(C.page, 'private-App.Models.User.3', false)).toBe(419)
  })

  test('ออกจากระบบ → WebSocket เก่าปิด; ล็อกอินคนใหม่ใน context เดิม → สมัครเฉพาะช่องคนใหม่', async () => {
    const closedBefore = B.wsClosed
    await B.page.getByRole('button', { name: 'ออกจากระบบ' }).click()
    await B.page.waitForURL('**/login')
    await expect.poll(() => B.wsClosed - closedBefore, { timeout: 8000 }).toBeGreaterThanOrEqual(1)
    expect(B.wsOpen).toBe(0)
    await login(B.page, OTHER_MEMBER.email)
    await B.page.waitForTimeout(2000)
    expect(subscribed(B)).toEqual(['private-App.Models.User.2', 'private-App.Models.User.3'])
    expect(B.wsOpen).toBe(1)
  })

  test('Reverb หยุด: PATCH ยัง 200 (ไม่มี toast); Reverb กลับ → ผู้รับต่อใหม่และเห็นสถานะจริง', async () => {
    test.skip(!process.env.LAB20_STATE && !process.env.LAB20_CTL, 'ต้องเริ่ม Reverb ด้วย lab20-ctl.mjs (มี PID ที่บันทึกไว้)')
    // B ตอนนี้คือสมศักดิ์ (id 3) = ผู้รับงาน 3; C เป็นสมศักดิ์อีก context หนึ่ง
    expect(ctl('stop', 'reverb')).toContain('คืนแล้ว')
    await A.page.waitForTimeout(1500)
    const resp = A.page.waitForResponse((r) => r.url().includes('/api/v1/tasks/3') && r.request().method() === 'PATCH')
    await A.page.locator('#status-3').selectOption('doing')
    expect((await resp).status()).toBe(200)
    await expect(C.page.getByText('งาน #3 เปลี่ยนสถานะเป็น')).toHaveCount(0) // เหตุการณ์หาย ไม่มี toast
    expect(await C.page.locator('#status-3').inputValue()).toBe('todo')
    expect(ctl('start', 'reverb')).toContain('พร้อม')
    const tBack = Date.now()
    await expect(C.page.locator('#status-3')).toHaveValue('doing', { timeout: 90_000 }) // ต่อใหม่ + refetch
    console.log(`วัด: Reverb พร้อมแล้ว → ผู้รับต่อใหม่และเห็นสถานะจริงใน ${((Date.now() - tBack) / 1000).toFixed(1)} วินาที`)
    await expect(C.page.getByText('งาน #3 เปลี่ยนสถานะเป็น')).toHaveCount(0) // เหตุการณ์ที่พลาดไม่ถูกส่งซ้ำ
  })

  test('หลังต่อใหม่: เหตุการณ์ถัดไปมาถึงผู้รับ (1 toast) — วัดเวลาจาก PATCH ถึง toast', async () => {
    const toastC = C.page.getByText('งาน #3 เปลี่ยนสถานะเป็น')
    const t0 = Date.now()
    const resp = A.page.waitForResponse((r) => r.url().includes('/api/v1/tasks/3') && r.request().method() === 'PATCH')
    await A.page.locator('#status-3').selectOption('done')
    expect((await resp).status()).toBe(200)
    await expect(toastC).toHaveCount(1, { timeout: 10_000 })
    console.log(`วัด: PATCH → toast หลังต่อใหม่ ${((Date.now() - t0) / 1000).toFixed(2)} วินาที`)
    await C.page.waitForTimeout(1500)
    await expect(toastC).toHaveCount(1) // ไม่ซ้ำ
  })
})
