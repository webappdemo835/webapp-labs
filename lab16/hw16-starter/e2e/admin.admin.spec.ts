import { expect, test } from './fixtures.ts'

test.describe('เส้นทาง /admin (admin จาก storageState)', () => {
  test('admin เห็นแดชบอร์ด; chunk ของหน้านี้ถูกโหลดเมื่อเข้าหน้านี้เท่านั้น (route lazy)', async ({ page, tasksPage }) => {
    const chunks: string[] = []
    page.on('request', (r) => /AdminPage-.*\.js/.test(r.url()) && chunks.push(r.url()))
    await tasksPage.goto()
    expect(chunks).toHaveLength(0)
    await page.getByRole('link', { name: 'ผู้ดูแล' }).click()
    await expect(page.getByRole('heading', { name: 'แดชบอร์ดผู้ดูแล' })).toBeVisible()
    await expect.poll(() => chunks.length).toBe(1)
  })

  test('ลบงานด้วย dialog: โฟกัสเริ่มต้นที่ปุ่มยกเลิก, Esc ปิดแล้วโฟกัสกลับที่ปุ่มเปิด', async ({ page, createTodoTask }) => {
    const task = await createTodoTask()
    await page.goto(`/tasks/${task.id}`)
    const open = page.getByRole('button', { name: 'ลบงาน' })
    await open.click()
    const dialog = page.getByRole('dialog', { name: 'ลบงานนี้หรือไม่' })
    await expect(dialog).toBeVisible()
    await expect(dialog.getByRole('button', { name: 'ยกเลิก' })).toBeFocused()
    await page.keyboard.press('Tab')
    await expect(dialog.getByRole('button', { name: 'ลบงาน' })).toBeFocused() // Tab ไปปุ่มถัดไปใน dialog (พื้นหลัง inert: ไม่ไปลิงก์ในหน้า)
    await page.keyboard.press('Escape')
    await expect(dialog).toBeHidden()
    await expect(open).toBeFocused()
  })
})
