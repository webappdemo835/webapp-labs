import { QueryClientProvider } from '@tanstack/react-query'
import { RouterProvider } from 'react-router/dom'
import { queryClient } from './api/queryClient.ts'
import { setNavigator } from './api/session.ts'
import { createAppRouter } from './routes/router.tsx'

// router และ QueryClient สร้างครั้งเดียวนอก React tree
const router = createAppRouter()
// session.ts ไม่ import router (กัน import วน): ให้ router ลงทะเบียนวิธีนำทางไว้ที่นี่
setNavigator((to) => void router.navigate(to, { replace: true }))

export default function App() {
  return (
    <QueryClientProvider client={queryClient}>
      <RouterProvider router={router} />
    </QueryClientProvider>
  )
}
