import { expect, test } from './fixtures.ts'

// baseline ต้องสร้างในสภาพแวดล้อมเดียวกับที่รัน แล้วตรวจด้วยสายตาก่อนยอมรับ (npx playwright test visual --update-snapshots)
// ห้ามแก้ปัญหาด้วย --update-snapshots ทุกครั้งโดยไม่ดู diff
test('visual: หน้ารายการงาน (ข้อมูลตรึงหลัง reset-db)', async ({ page, tasksPage }) => {
  await tasksPage.goto()
  await expect(tasksPage.items()).toHaveCount(10)
  await expect(page).toHaveScreenshot('tasks.png', { fullPage: true })
})
