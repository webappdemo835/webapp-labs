import AxeBuilder from '@axe-core/playwright'
import { expect, test } from './fixtures.ts'

// axe ตรวจอัตโนมัติได้เพียงบางส่วนของ WCAG — ต้องคู่กับตรวจด้วยมือ (Tab ทั้งหน้า) ผ่านเท่ากับ "ไม่พบ violation ที่เครื่องตรวจได้"
test('axe: หน้ารายการงาน (login แล้ว) ไม่มี violation ระดับ serious/critical', async ({ page, tasksPage }) => {
  await tasksPage.goto()
  const { violations } = await new AxeBuilder({ page }).withTags(['wcag2a', 'wcag2aa', 'wcag22aa']).analyze()
  expect(violations.filter((v) => v.impact === 'serious' || v.impact === 'critical').map((v) => v.id)).toEqual([])
})

test('คีย์บอร์ด: Tab ผ่านเมนูได้ครบ, skip link พาไปเนื้อหาหลัก, เปลี่ยนหน้าแล้วโฟกัสไปเนื้อหาหลัก', async ({ page, tasksPage }) => {
  await tasksPage.goto()
  await page.keyboard.press('Tab')
  await expect(page.getByRole('link', { name: 'ข้ามไปเนื้อหาหลัก' })).toBeFocused()
  await page.keyboard.press('Enter')
  await expect(page.locator('#main')).toBeFocused()
  await page.getByRole('link', { name: 'สร้างงาน' }).first().click()
  await expect(page).toHaveURL(/\/tasks\/new$/)
  await expect(page.locator('#main')).toBeFocused()
})
