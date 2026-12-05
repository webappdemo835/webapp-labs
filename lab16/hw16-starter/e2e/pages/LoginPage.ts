import { expect, type Page } from '@playwright/test'

// Page Object: locator เป็น role/label (ไม่ผูกกับ class/โครง DOM) และเมธอดเป็นการกระทำของผู้ใช้
export class LoginPage {
  readonly page: Page
  constructor(page: Page) {
    this.page = page
  }
  email() {
    return this.page.getByLabel('อีเมล')
  }
  password() {
    return this.page.getByLabel('รหัสผ่าน')
  }
  submit() {
    return this.page.getByRole('button', { name: 'เข้าสู่ระบบ' })
  }
  alert() {
    return this.page.getByRole('alert')
  }
  async goto(query = '') {
    await this.page.goto(`/login${query}`)
    await expect(this.page.getByRole('heading', { name: 'เข้าสู่ระบบ' })).toBeVisible()
  }
  async login(email: string, password: string) {
    await this.email().fill(email)
    await this.password().fill(password)
    await this.submit().click()
  }
}
