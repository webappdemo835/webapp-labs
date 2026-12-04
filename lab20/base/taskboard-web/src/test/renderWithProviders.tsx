import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import { MemoryRouter } from 'react-router'
import { AuthSessionContext, can as canDo, type Action } from '../features/auth/authSessionContext.ts'
import type { Task, User } from '../types.ts'

export const member: User = { id: 2, name: 'สมหญิง', email: 'somying@example.com', role: 'member' }
export const admin: User = { id: 1, name: 'สมชาย', email: 'somchai@example.com', role: 'admin' }

interface Options {
  route?: string
  user?: User
}

// ห่อด้วย provider จริง: QueryClient ใหม่ทุกเทสต์ (retry: false, gcTime: 0) + MemoryRouter (+ ผู้ใช้ปัจจุบัน)
// i18n เริ่มต้นเป็นไทยใน setup.ts; mock เครือข่ายที่ชั้น fetch (ไม่ mock React Query)
export function renderWithProviders(ui: ReactElement, options: Options = {}) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, gcTime: 0 }, mutations: { retry: false } } })
  const { user } = options
  const inner = user ? <AuthSessionContext value={{ user, can: (a: Action, t?: Task) => canDo(user, a, t) }}>{ui}</AuthSessionContext> : ui
  const result = render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[options.route ?? '/']}>{inner}</MemoryRouter>
    </QueryClientProvider>,
  )
  return { ...result, queryClient }
}
