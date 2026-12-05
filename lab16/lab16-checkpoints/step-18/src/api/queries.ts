import { queryOptions } from '@tanstack/react-query'
import { isUser } from '../guards.ts'
import { isPaginatedTasks } from '../guards.ts'
import { isTaskEnvelope } from '../guards.ts'
import type { TaskFilters, User } from '../types.ts'
import type { Task, TaskStatus } from '../types.ts'
import { request, requestAs, type RequestOptions } from './api.ts'

// queryKey เป็นตัวระบุแคช: ค่าที่ทำให้ผลต่างกัน (ตัวกรอง, หน้า, id) ต้องอยู่ใน key
export const queryKeys = {
  me: ['me'] as const,
  tasks: {
    all: ['tasks'] as const,
    list: (f: TaskFilters) => ['tasks', 'list', f] as const,
    detail: (id: number) => ['tasks', 'detail', id] as const,
  },
}

export function fetchMe(signal: AbortSignal | undefined, onUnauthorized: RequestOptions['onUnauthorized'] = 'end'): Promise<User> {
  return requestAs('/api/v1/auth/me', isUser, { signal, onUnauthorized })
}

// me ที่ cache ไว้ 30 วินาทีจะไม่ถามเซิร์ฟเวอร์ใหม่ — guard จึงขอ staleTime: 0 เอง (ดู routes/authMiddleware.ts)
export const meQueryOptions = queryOptions({
  queryKey: queryKeys.me,
  queryFn: ({ signal }) => fetchMe(signal),
  staleTime: 30_000,
})

export function tasksQueryOptions(filters: TaskFilters) {
  const params = new URLSearchParams({ page: String(filters.page) })
  if (filters.status !== 'all') params.set('status', filters.status)
  return queryOptions({
    queryKey: queryKeys.tasks.list(filters),
    queryFn: ({ signal }) => requestAs(`/api/v1/tasks?${params}`, isPaginatedTasks, { signal }),
  })
}

export function taskQueryOptions(id: number) {
  return queryOptions({
    queryKey: queryKeys.tasks.detail(id),
    queryFn: ({ signal }) => requestAs(`/api/v1/tasks/${id}`, isTaskEnvelope, { signal }).then((r) => r.data),
  })
}

// ----- ฟังก์ชันคำขอที่ไม่ใช่การอ่าน (ใช้กับ useMutation) -----
export function postLogin(email: string, password: string): Promise<User> {
  return requestAs('/api/v1/auth/login', isUser, { method: 'POST', body: { email, password }, onUnauthorized: 'return' })
}
export function postLogout(): Promise<unknown> {
  return request('/api/v1/auth/logout', { method: 'POST', onUnauthorized: 'return', allowWhileEnding: true })
}
export function patchTaskStatus(id: number, status: TaskStatus): Promise<Task> {
  return requestAs(`/api/v1/tasks/${id}`, isTaskEnvelope, { method: 'PATCH', body: { status } }).then((r) => r.data)
}
export interface NewTask {
  project_id: number
  title: string
  assignee_id?: number
  due_date?: string
}
export function postTask(input: NewTask): Promise<Task> {
  return requestAs('/api/v1/tasks', isTaskEnvelope, { method: 'POST', body: input }).then((r) => r.data)
}
export function deleteTask(id: number): Promise<unknown> {
  return request(`/api/v1/tasks/${id}`, { method: 'DELETE' })
}
