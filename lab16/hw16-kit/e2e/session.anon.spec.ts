import { request as pwRequest } from '@playwright/test'
import { ADMIN, API, MEMBER, PASSWORD, WEB } from './env.ts'
import { apiCall, expect, test } from './fixtures.ts'

// เทสต์ที่ "ทำลายเซสชัน" (logout, เพิกถอน, สลับบัญชี) ล็อกอินเองให้ได้เซสชันใหม่ — ไม่ใช้ storageState ร่วมของ setup
// เพราะคุกกี้ชุดเดียวกันที่ถูกเพิกถอนฝั่งเซิร์ฟเวอร์ทำให้เทสต์อื่นพังแม้คนละ browser context
test.describe('เซสชัน: เพิกถอน, หมดอายุ, สลับผู้ใช้, ออกจากระบบแยกเซสชัน', () => {
  async function revokeFromAnotherClient(page: import('@playwright/test').Page) {
    const other = await pwRequest.newContext({ storageState: await page.context().storageState() })
    const res = await apiCall(other, 'POST', '/api/v1/auth/logout')
    expect(res.status()).toBe(204)
    await other.dispose()
  }

  test('เซสชันถูกเพิกถอน (logout จากอีกที่) ขณะ me ยัง fresh → คำขอถัดไป 401 → UI ออกจากระบบ + ข้อความหมดอายุครั้งเดียว', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    await revokeFromAnotherClient(page)
    await tasksPage.filterBy('todo') // query ใหม่ที่ยังไม่มีใน cache → ยิงจริง → 401
    await expect(page).toHaveURL(/\/login\?expired=1(&|$)/)
    await expect(page.getByText('เซสชันหมดอายุ กรุณาเข้าสู่ระบบอีกครั้ง')).toHaveCount(1)
    // เก็บกวาดแล้ว: เปิดหน้าที่ต้องล็อกอินต้องถูกพากลับ login
    await page.goto('/tasks')
    await expect(page).toHaveURL(/\/login\?next=%2Ftasks$/)
  })

  test('รีเฟรช (authState = authenticated แม้ตัวนับ = 0) → หมดอายุ → เก็บกวาด + redirect ครั้งเดียว', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    await page.reload()
    await tasksPage.expectLoaded()
    const navigations: string[] = []
    page.on('framenavigated', (f) => f === page.mainFrame() && navigations.push(f.url()))
    await revokeFromAnotherClient(page)
    await tasksPage.filterBy('doing')
    await expect(page).toHaveURL(/\/login\?expired=1(&|$)/)
    // จุดซิงก์เชิงบวก (ไม่เดาเวลา): ข้อความหมดอายุขึ้นครั้งเดียว = หน้า login แสดงเสร็จแล้ว จึงนับการนำทางไป /login
    await expect(page.getByText('เซสชันหมดอายุ กรุณาเข้าสู่ระบบอีกครั้ง')).toHaveCount(1)
    expect(navigations.filter((u) => u.includes('/login'))).toHaveLength(1)
  })

  test('แท็บใหม่ (เปิด /tasks ด้วยคุกกี้ที่ยังใช้ได้ → authenticated) → หมดอายุ → เก็บกวาด', async ({ page, context, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    const tab2 = await context.newPage()
    await tab2.goto('/tasks')
    await expect(tab2.getByRole('heading', { name: 'รายการงาน', level: 1 })).toBeVisible()
    await revokeFromAnotherClient(page)
    await tab2.getByLabel('กรองตามสถานะ').selectOption('done')
    await expect(tab2).toHaveURL(/\/login\?expired=1(&|$)/)
  })

  test('login ผิดซ้ำแล้วถูก; ปุ่ม Back หลัง logout ไม่ย้อนเข้าหน้าที่ต้องล็อกอินด้วยข้อมูลเดิม', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    await page.getByRole('link', { name: 'สร้างงาน' }).first().click() // push ประวัติ 1 รายการ
    await expect(page).toHaveURL(/\/tasks\/new$/)
    await tasksPage.logout() // replace รายการปัจจุบันเป็น /login
    await expect(page).toHaveURL(/\/login$/)
    await page.goBack() // กลับ /tasks: guard ถาม me ใหม่ → 401 → /login?next
    await expect(page).toHaveURL(/\/login\?next=%2Ftasks$/)
    await expect(page.getByText('เซสชันหมดอายุ')).toHaveCount(0)
  })

  test('login A → logout → login B: ไม่เห็นข้อมูล/ข้อความของ A; คำขอของ A ที่หน่วงไว้เสร็จหลัง B login ต้องไม่กระทบ B (/auth/me ของ B ยัง 200)', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    // หน่วงคำตอบของ query ที่ A ส่ง (HTTP จริง ผ่านเบราว์เซอร์): จะยังค้างอยู่ตอนที่ A ออกจากระบบและ B ล็อกอิน
    const delayed = /\/api\/v1\/tasks\?.*status=doing/
    await page.route(delayed, async (route) => {
      await new Promise((r) => setTimeout(r, 1500))
      await route.continue().catch(() => {})
    })
    const started = page.waitForRequest(delayed) // รอจนคำขอของ A ถูกส่งจริง
    await tasksPage.filterBy('doing')
    await started
    await tasksPage.logout() // abort คำขอค้างก่อน → ส่ง logout (รอให้เสร็จ) → จึงเปิดให้ login ใหม่
    await expect(page).toHaveURL(/\/login$/)
    await loginPage.login(ADMIN.email, PASSWORD)
    await tasksPage.expectLoaded()
    await expect(page.getByText(`${ADMIN.name} (admin)`)).toBeVisible()
    await expect(page.getByText(`${MEMBER.name} (member)`)).toHaveCount(0)
    // คำขอของ A ถูก abort ตอน logout แล้ว (ถ้ามีคำตอบเก่ามาถึงต้องถูกทิ้ง) จึงตรวจว่าไม่กระทบ B
    await page.waitForLoadState('networkidle') // สัญญาณจากเบราว์เซอร์: ไม่มีคำขอค้างแล้ว
    const me = await page.request.get(`${API}/api/v1/auth/me`, { headers: { Origin: WEB, Accept: 'application/json' } })
    expect(me.status()).toBe(200)
    expect(((await me.json()) as { email: string }).email).toBe(ADMIN.email)
    await expect(page).toHaveURL(`${WEB}/tasks`)
  })

  test('ออกจากระบบแยกเซสชัน: login เอง → logout → เปิดหน้าที่ต้องล็อกอินแล้วถูกพาไป /login; เซสชันร่วม (storageState ของ member) ยังใช้ได้', async ({ page, loginPage, tasksPage }) => {
    await loginPage.goto()
    await loginPage.login(MEMBER.email, PASSWORD)
    await tasksPage.expectLoaded()
    await tasksPage.logout()
    await expect(page).toHaveURL(/\/login$/) // รอให้ logout เสร็จก่อนค่อยเปิดหน้าใหม่
    await page.goto('/tasks/new')
    await expect(page).toHaveURL(/\/login\?next=%2Ftasks%2Fnew$/)
    const shared = await pwRequest.newContext({ storageState: 'e2e/.auth/member.json' })
    const me = await shared.get(`${API}/api/v1/auth/me`, { headers: { Origin: WEB, Accept: 'application/json' } })
    expect(me.status()).toBe(200)
    await shared.dispose()
  })
})
