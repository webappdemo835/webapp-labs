import { test as base, expect, request as pwRequest, type APIRequestContext } from '@playwright/test'
import { ADMIN, API, MEMBER, WEB } from './env.ts'
import { LoginPage } from './pages/LoginPage.ts'
import { TasksPage } from './pages/TasksPage.ts'

// รหัสเฉพาะรอบรัน: ชื่องานที่สร้างในเทสต์มี RUN_ID เพื่อไม่ชนข้อมูลตรึงและลบทิ้งได้ถูกตัว
export const RUN_ID = `e2e${Date.now().toString(36)}`

// คำขอ "เขียน" ผ่าน APIRequestContext ที่มีคุกกี้เซสชัน: ต้องใส่ Origin และ X-XSRF-TOKEN เอง (ไม่ใช่เบราว์เซอร์)
export async function apiCall(ctx: APIRequestContext, method: 'POST' | 'PATCH' | 'DELETE' | 'GET', path: string, data?: unknown) {
  const state = await ctx.storageState()
  const xsrf = state.cookies.find((c) => c.name === 'XSRF-TOKEN')
  const headers: Record<string, string> = { Origin: WEB, Accept: 'application/json' }
  if (xsrf) headers['X-XSRF-TOKEN'] = decodeURIComponent(xsrf.value)
  return ctx.fetch(`${API}${path}`, { method, headers, data })
}

async function contextFor(file: string) {
  return pwRequest.newContext({ storageState: file })
}

interface Fixtures {
  loginPage: LoginPage
  tasksPage: TasksPage
  // สร้างงานใหม่ (สถานะ todo, assignee = สมหญิง) ด้วยเซสชันของ member; หลังเทสต์ admin ลบงานนั้น (ไม่ reset ฐานกลางชุด ไม่แตะงาน 5 ของข้อมูลตรึง)
  createTodoTask: (suffix?: string) => Promise<{ id: number; title: string }>
}

export const test = base.extend<Fixtures>({
  loginPage: async ({ page }, provide) => provide(new LoginPage(page)),
  tasksPage: async ({ page }, provide) => provide(new TasksPage(page)),
  createTodoTask: async ({ browserName: _browserName }, provide) => {
    const created: number[] = []
    const member = await contextFor('e2e/.auth/member.json')
    await provide(async (suffix = '') => {
      const title = `${RUN_ID}-${created.length + 1}${suffix}`
      const res = await apiCall(member, 'POST', '/api/v1/tasks', { project_id: 1, title, assignee_id: MEMBER.id })
      expect(res.status(), 'สร้างงานด้วยเซสชันของ member').toBe(201)
      const id = ((await res.json()) as { data: { id: number } }).data.id
      created.push(id)
      return { id, title }
    })
    const admin = await contextFor('e2e/.auth/admin.json')
    for (const id of created) {
      const res = await apiCall(admin, 'DELETE', `/api/v1/tasks/${id}`)
      expect(res.status(), 'admin ลบงานของเทสต์').toBe(204)
    }
    await member.dispose()
    await admin.dispose()
  },
})

export { expect, ADMIN, MEMBER }

// ลบงานทดสอบทั้งหมดที่ชื่อขึ้นต้นด้วย prefix (ใช้เก็บกวาดงานที่สร้างผ่านหน้าจอ) ด้วยเซสชัน admin
export async function deleteTasksByPrefix(prefix: string): Promise<number> {
  const admin = await contextFor('e2e/.auth/admin.json')
  let deleted = 0
  for (let page = 1; page <= 20; page++) {
    const res = await apiCall(admin, 'GET', `/api/v1/tasks?per_page=50&page=${page}`)
    const rows = ((await res.json()) as { data: { id: number; title: string }[] }).data
    for (const row of rows.filter((r) => r.title.startsWith(prefix))) {
      const del = await apiCall(admin, 'DELETE', `/api/v1/tasks/${row.id}`)
      if (del.status() === 204) deleted++
    }
    if (rows.length < 50) break
  }
  await admin.dispose()
  return deleted
}
