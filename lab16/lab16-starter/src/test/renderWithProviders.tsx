import { QueryClient, QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import { MemoryRouter } from 'react-router'


interface Options {
  route?: string
}

// ห่อด้วย provider จริง: QueryClient ใหม่ทุกเทสต์ (retry: false, gcTime: 0) + MemoryRouter (+ ผู้ใช้ปัจจุบัน)
// i18n เริ่มต้นเป็นไทยใน setup.ts; mock เครือข่ายที่ชั้น fetch (ไม่ mock React Query)
export function renderWithProviders(ui: ReactElement, options: Options = {}) {
  const queryClient = new QueryClient({ defaultOptions: { queries: { retry: false, gcTime: 0 }, mutations: { retry: false } } })
  const inner = ui
  const result = render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[options.route ?? '/']}>{inner}</MemoryRouter>
    </QueryClientProvider>,
  )
  return { ...result, queryClient }
}
