import { request as pwRequest } from '@playwright/test'
import { API, PASSWORD, WEB } from './env.ts'
import { expect, MEMBER, test } from './fixtures.ts'

test.describe('เข้า/ออกจากระบบ (ไม่มีเซสชันตั้งต้น)', () => {
  test('เปิด /tasks ตอนไม่ล็อกอิน → /login?next พร้อมไม่มีข้อความหมดอายุ', async ({ page }) => {
    await page.goto('/tasks')
    await expect(page).toHaveURL(/\/login\?next=%2Ftasks$/)
    await expect(page.getByRole('heading', { name: 'เข้าสู่ระบบ' })).toBeVisible()
    await expect(page.getByText('เซสชันหมดอายุ')).toHaveCount(0)
  })

  for (const next of ['https://evil.example', '//evil.example', '/login', '/\\evil.example']) {
    test(`next=${next} ถูกปฏิเสธ → ไป /tasks`, async ({ page, loginPage }) => {
      await loginPage.goto(`?next=${encodeURIComponent(next)}`)
      await loginPage.login(MEMBER.email, PASSWORD)
      await expect(page).toHaveURL(`${WEB}/tasks`)
    })
  }

  test('login ผิด → ข้อความที่ฟอร์ม (401) ไม่ใช่ข้อความหมดอายุ', async ({ page, loginPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, 'wrong-password-x')
    await expect(loginPage.alert()).toHaveText('อีเมลหรือรหัสผ่านไม่ถูกต้อง')
    await expect(page).toHaveURL(/\/login$/)
  })

  test('ส่งฟอร์มว่าง: ข้อความไทยใต้ช่อง + aria-invalid + โฟกัสช่องแรก (Chromium จริง; noValidate)', async ({ loginPage }) => {
    await loginPage.goto()
    await loginPage.submit().click()
    await expect(loginPage.email()).toHaveAttribute('aria-invalid', 'true')
    await expect(loginPage.email()).toBeFocused()
    await expect(loginPage.page.getByText('กรุณากรอกข้อมูลในช่องนี้')).toHaveCount(2)
    await loginPage.email().fill('not-an-email')
    await loginPage.submit().click()
    await expect(loginPage.page.getByText('รูปแบบอีเมลไม่ถูกต้อง')).toBeVisible()
  })

  test('login ไม่ใส่ X-XSRF-TOKEN → 419 (negative control) และใส่ → 200', async () => {
    const ctx = await pwRequest.newContext()
    const headers = { Origin: WEB, Accept: 'application/json', 'Content-Type': 'application/json' }
    const csrf = await ctx.get(`${API}/sanctum/csrf-cookie`, { headers })
    expect(csrf.status()).toBe(204)
    const without = await ctx.post(`${API}/api/v1/auth/login`, { headers, data: { email: MEMBER.email, password: PASSWORD } })
    expect(without.status()).toBe(419)
    const xsrf = (await ctx.storageState()).cookies.find((c) => c.name === 'XSRF-TOKEN')
    const withToken = await ctx.post(`${API}/api/v1/auth/login`, { headers: { ...headers, 'X-XSRF-TOKEN': decodeURIComponent(xsrf?.value ?? '') }, data: { email: MEMBER.email, password: PASSWORD } })
    expect(withToken.status()).toBe(200)
    await ctx.dispose()
  })

  test('login ถูก → เห็นรายการงาน 10 งาน; รีเฟรชยังล็อกอินอยู่; ออกจากระบบ → /login', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    await expect(page.getByText('มี 10 งาน')).toBeVisible()
    await page.reload()
    await tasksPage.expectLoaded()
    await tasksPage.logout()
    await expect(page).toHaveURL(/\/login$/)
    await page.goto('/tasks')
    await expect(page).toHaveURL(/\/login\?next=%2Ftasks$/)
  })

  test('guard เจอ network ล้ม / 500 ตอนถาม me → ไม่ redirect ไม่เก็บกวาด แสดงหน้าข้อผิดพลาด', async ({ page }) => {
    await page.route('**/api/v1/auth/me', (route) => route.fulfill({ status: 500, contentType: 'application/problem+json', body: JSON.stringify({ type: 'about:blank', title: 'Server Error', status: 500 }) }))
    await page.goto('/tasks')
    await expect(page.getByRole('heading', { name: 'เกิดข้อผิดพลาด' })).toBeVisible()
    await expect(page).toHaveURL(`${WEB}/tasks`)
    await page.unroute('**/api/v1/auth/me')
    await page.route('**/api/v1/auth/me', (route) => route.abort('failed'))
    await page.goto('/tasks')
    await expect(page.getByRole('heading', { name: 'เกิดข้อผิดพลาด' })).toBeVisible({ timeout: 15_000 })
    await expect(page).toHaveURL(`${WEB}/tasks`)
  })

  test('หน้าสาธารณะ: ภาษาสลับได้และคงค่าหลังรีเฟรช, <html lang> ตาม', async ({ page }) => {
    await page.goto('/about')
    await expect(page.locator('html')).toHaveAttribute('lang', 'th')
    await page.getByRole('button', { name: 'EN' }).click()
    await expect(page.getByRole('heading', { name: 'About taskboard' })).toBeVisible()
    await expect(page.locator('html')).toHaveAttribute('lang', 'en')
    await page.reload()
    await expect(page.getByRole('heading', { name: 'About taskboard' })).toBeVisible()
    await expect(page.locator('html')).toHaveAttribute('lang', 'en')
  })
})
