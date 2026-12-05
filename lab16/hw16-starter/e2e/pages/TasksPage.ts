import { expect, type Locator, type Page } from '@playwright/test'

export class TasksPage {
  readonly page: Page
  constructor(page: Page) {
    this.page = page
  }
  async goto(query = '') {
    await this.page.goto(`/tasks${query}`)
    await this.expectLoaded()
  }
  async expectLoaded() {
    await expect(this.page.getByRole('heading', { name: 'รายการงาน', level: 1 })).toBeVisible()
  }
  items(): Locator {
    return this.page.getByRole('list').getByRole('listitem').filter({ has: this.page.getByRole('link') })
  }
  filter(): Locator {
    return this.page.getByLabel('กรองตามสถานะ')
  }
  async filterBy(status: 'todo' | 'doing' | 'done' | 'all') {
    await this.filter().selectOption(status)
  }
  statusSelect(title: string): Locator {
    return this.page.getByLabel(`เปลี่ยนสถานะของงาน ${title}`)
  }
  async changeStatus(title: string, status: 'todo' | 'doing' | 'done') {
    await this.statusSelect(title).selectOption(status)
  }
  async logout() {
    await this.page.getByRole('button', { name: 'ออกจากระบบ' }).click()
  }
}
