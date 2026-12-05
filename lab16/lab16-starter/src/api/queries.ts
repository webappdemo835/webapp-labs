import { isUser } from '../guards.ts'
import type { TaskFilters, User } from '../types.ts'
import type { Task } from '../types.ts'
import { request, requestAs } from './api.ts'

// queryKey เป็นตัวระบุแคช: ค่าที่ทำให้ผลต่างกัน (ตัวกรอง, หน้า, id) ต้องอยู่ใน key
export const queryKeys = {
  me: ['me'] as const,
  tasks: {
    all: ['tasks'] as const,
    list: (f: TaskFilters) => ['tasks', 'list', f] as const,
    detail: (id: number) => ['tasks', 'detail', id] as const,
  },
}

// TODO ขั้น 8: meQueryOptions = queryOptions({ queryKey: queryKeys.me, queryFn: ... GET /api/v1/auth/me, staleTime: 30_000 })
export type { User }

// TODO ขั้น 10: tasksQueryOptions(filters) — queryKey ต้องมีตัวกรอง (queryKeys.tasks.list(filters))
export type { Task }


// ----- ฟังก์ชันคำขอที่ไม่ใช่การอ่าน (ใช้กับ useMutation) -----
export function postLogin(email: string, password: string): Promise<User> {
  return requestAs('/api/v1/auth/login', isUser, { method: 'POST', body: { email, password }, onUnauthorized: 'return' })
}
export function postLogout(): Promise<unknown> {
  return request('/api/v1/auth/logout', { method: 'POST', onUnauthorized: 'return', allowWhileEnding: true })
}
