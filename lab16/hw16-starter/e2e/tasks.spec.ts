import { ADMIN } from './env.ts'
import { apiCall, deleteTasksByPrefix, expect, MEMBER, RUN_ID, test } from './fixtures.ts'
import { request as pwRequest } from '@playwright/test'

test.describe('รายการงาน (member จาก storageState)', () => {
  test('เห็น 10 งาน; ตัวกรองอยู่ใน URL; รีเฟรช/ปุ่มย้อนกลับถูกต้อง', async ({ page, tasksPage }) => {
    await tasksPage.goto()
    await expect(tasksPage.items()).toHaveCount(10)
    await tasksPage.filterBy('todo')
    await expect(page).toHaveURL(/\?status=todo$/)
    await expect(tasksPage.items()).toHaveCount(5)
    await page.reload()
    await expect(tasksPage.filter()).toHaveValue('todo')
    await expect(tasksPage.items()).toHaveCount(5)
    await page.goBack()
    await expect(page).toHaveURL(/\/tasks$/)
    await expect(tasksPage.items()).toHaveCount(10)
    await page.goForward()
    await expect(tasksPage.filter()).toHaveValue('todo')
  })

  test('ค่า status เสียใน URL → ใช้ "ทั้งหมด"', async ({ page, tasksPage }) => {
    await page.goto('/tasks?status=banana&page=-3')
    await tasksPage.expectLoaded()
    await expect(tasksPage.filter()).toHaveValue('all')
    await expect(tasksPage.items()).toHaveCount(10)
  })

  test('เส้นทางซ้อน: เปิด /tasks/:id ตรง ๆ แล้วกลับรายการ; id ที่ไม่มี → ข้อความ + ลิงก์กลับ', async ({ page, tasksPage }) => {
    await page.goto('/tasks/1')
    await expect(page.getByRole('heading', { name: 'ออกแบบหน้าแรก', level: 1 })).toBeVisible()
    await page.getByRole('link', { name: 'กลับไปรายการงาน' }).click()
    await tasksPage.expectLoaded()
    await page.goto('/tasks/99999')
    await expect(page.getByRole('alert')).toContainText('ไม่พบ')
  })

  test('เปลี่ยนสถานะ: todo→done = 409 (ข้อความไทย) แล้ว todo→doing = 200 รายการอัปเดต; งานของคนอื่น = ปิด + API 403', async ({ page, tasksPage, createTodoTask }) => {
    const task = await createTodoTask()
    await tasksPage.goto('?status=todo') // งาน todo ทั้งหมดไม่เกิน 1 หน้า (งานใหม่ต้องอยู่ในหน้านี้)
    await tasksPage.changeStatus(task.title, 'done')
    await expect(page.getByText('ห้ามเปลี่ยน todo เป็น done')).toBeVisible()
    await tasksPage.changeStatus(task.title, 'doing')
    await expect(page.getByText('เปลี่ยนสถานะแล้ว')).toBeVisible()
    await expect(tasksPage.statusSelect(task.title)).toHaveCount(0) // ออกจากรายการ todo (query ถูก invalidate)
    await tasksPage.filterBy('doing')
    await expect(tasksPage.statusSelect(task.title)).toHaveValue('doing')
    await tasksPage.filterBy('all')
    // งาน 2 เป็นของสมศักดิ์: UI ปิดตัวเลือก (UX) และเซิร์ฟเวอร์ปฏิเสธจริง (ด่านจริง = Policy → 403)
    await expect(tasksPage.statusSelect('ทำฟอร์มสั่งซื้อ')).toBeDisabled()
    const member = await pwRequest.newContext({ storageState: 'e2e/.auth/member.json' })
    const res = await apiCall(member, 'PATCH', '/api/v1/tasks/2', { status: 'done' })
    expect(res.status()).toBe(403)
    await member.dispose()
  })

  test('สร้างงานผ่านหน้าจอ: ตรวจฝั่งไคลเอนต์ + ชื่อซ้ำ → 422 ใต้ช่อง + โฟกัส; สร้างสำเร็จกลับรายการ', async ({ page, createTodoTask }) => {
    const existing = await createTodoTask('-dup')
    await page.goto('/tasks/new')
    await page.getByRole('button', { name: 'สร้างงาน' }).click()
    await expect(page.getByText('ชื่องานต้องไม่ว่าง')).toBeVisible()
    await expect(page.getByText('กรุณาเลือกโครงการ')).toBeVisible()
    await expect(page.getByLabel('ชื่องาน')).toBeFocused()
    await page.getByLabel('ชื่องาน').fill(existing.title)
    await page.getByLabel('โครงการ').selectOption('1')
    await page.getByRole('button', { name: 'สร้างงาน' }).click()
    await expect(page.getByText('มีงานชื่อนี้ในโปรเจกต์แล้ว')).toBeVisible()
    await expect(page.getByLabel('ชื่องาน')).toBeFocused()
    await expect(page.getByLabel('ชื่องาน')).toHaveAttribute('aria-invalid', 'true')
    const title = `${RUN_ID}-ui`
    await page.getByLabel('ชื่องาน').fill(title)
    await page.getByRole('button', { name: 'สร้างงาน' }).click()
    await expect(page).toHaveURL(/\/tasks$/)
    await expect(page.getByText('สร้างงานแล้ว')).toBeVisible()
    expect(await deleteTasksByPrefix(title)).toBe(1)
  })

  test('Error Boundary: error ตอน render → ข้อความสำรอง + ลองใหม่; error ใน onClick ไม่ถูกจับ (แอปยังใช้ได้)', async ({ page, tasksPage }) => {
    await tasksPage.goto()
    await page.getByRole('button', { name: 'ทดสอบ: ทำให้รายการพัง' }).click()
    await expect(page.getByRole('alert')).toContainText('แสดงรายการงานไม่ได้ในขณะนี้')
    await page.getByRole('button', { name: 'ลองใหม่' }).click()
    await expect(tasksPage.items()).toHaveCount(10)
    const errors: string[] = []
    page.on('pageerror', (e) => errors.push(e.message))
    await page.getByRole('button', { name: 'ทดสอบ: error ในปุ่ม' }).click()
    await expect.poll(() => errors.length).toBe(1)
    expect(errors[0]).toContain('Error Boundary ไม่จับ')
    await expect(tasksPage.items()).toHaveCount(10)
  })

  test('สิทธิ์: member เปิด /admin ตรง ๆ → ข้อความไม่มีสิทธิ์ (UI) + ไม่มีเมนูผู้ดูแล; DELETE ฝั่ง API ของ member = 403, admin = 204', async ({ page, createTodoTask }) => {
    const task = await createTodoTask()
    await page.goto('/admin')
    await expect(page.getByRole('heading', { name: 'ไม่มีสิทธิ์เข้าหน้านี้' })).toBeVisible()
    await expect(page.getByRole('link', { name: 'ผู้ดูแล' })).toHaveCount(0)
    const member = await pwRequest.newContext({ storageState: 'e2e/.auth/member.json' })
    expect((await apiCall(member, 'DELETE', `/api/v1/tasks/${task.id}`)).status()).toBe(403)
    await member.dispose()
    const admin = await pwRequest.newContext({ storageState: 'e2e/.auth/admin.json' })
    const extra = await apiCall(admin, 'POST', '/api/v1/tasks', { project_id: 1, title: `${RUN_ID}-admin-del` })
    const extraId = ((await extra.json()) as { data: { id: number } }).data.id
    expect((await apiCall(admin, 'DELETE', `/api/v1/tasks/${extraId}`)).status()).toBe(204)
    await admin.dispose()
    void ADMIN
    void MEMBER
  })

  test('ภาษา: สลับ TH→EN แล้วข้อความเปลี่ยน (วันที่ผ่าน Intl), รีเฟรชคงค่า, ข้อความที่มาจากเซิร์ฟเวอร์ไม่แปล', async ({ page, tasksPage }) => {
    await tasksPage.goto()
    await expect(page.getByText('ครบกำหนด').first()).toBeVisible()
    await page.getByRole('button', { name: 'EN' }).click()
    await expect(page.getByRole('heading', { name: 'Tasks', level: 1 })).toBeVisible()
    await expect(page.getByText('Due ').first()).toBeVisible()
    await page.reload()
    await expect(page.getByRole('heading', { name: 'Tasks', level: 1 })).toBeVisible()
    // งานในฐานข้อมูลเป็นข้อมูลผู้ใช้ — ไม่แปล
    await expect(page.getByRole('link', { name: 'ออกแบบหน้าแรก' })).toBeVisible()
    await page.getByRole('button', { name: 'ไทย' }).click()
    await expect(page.getByRole('heading', { name: 'รายการงาน', level: 1 })).toBeVisible()
  })
})
