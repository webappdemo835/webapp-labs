import { test as setup } from '@playwright/test'
import { ADMIN, MEMBER, PASSWORD } from './env.ts'
import { LoginPage } from './pages/LoginPage.ts'

// ล็อกอินครั้งเดียวต่อบทบาทแล้วเก็บ storageState (คุกกี้เซสชัน = ความลับระดับรหัสผ่านชั่วคราว: e2e/.auth/ อยู่ใน .gitignore)
// ต้องรันหลัง `composer reset-db` เสมอ — reset ล้างเซสชันทั้งหมดในฐาน
for (const [name, user] of [['member', MEMBER], ['admin', ADMIN]] as const) {
  setup(`ล็อกอิน ${name}`, async ({ page }) => {
    const login = new LoginPage(page)
    await login.goto()
    await login.login(user.email, PASSWORD)
    await page.waitForURL('**/tasks')
    await page.context().storageState({ path: `e2e/.auth/${name}.json` })
  })
}
