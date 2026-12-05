import { expect, test } from './fixtures.ts'

test('visual: หน้า login', async ({ page, loginPage }) => {
  await loginPage.goto()
  await expect(page).toHaveScreenshot('login.png')
})
