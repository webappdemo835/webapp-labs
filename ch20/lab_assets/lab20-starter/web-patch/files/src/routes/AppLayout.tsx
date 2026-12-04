import { Outlet } from 'react-router'
import { AuthSessionProvider } from '../features/auth/AuthSessionProvider.tsx'
import { useAuthSession } from '../features/auth/useAuthSession.ts'
import { Header } from '../components/Header.tsx'
import { useTaskNotifications } from '../realtime/useTaskNotifications.ts'

// ผู้ใช้ที่ล็อกอินแล้วเท่านั้นถึงสมัครช่องแจ้งเตือน (อยู่ใต้ AuthSessionProvider); สลับผู้ใช้ = userId เปลี่ยน = เชื่อมต่อใหม่
function NotificationsBridge() {
  const { user } = useAuthSession()
  useTaskNotifications(user.id)
  return null
}

// layout ของหน้าที่ต้องล็อกอิน: เมนู + <main> + <Outlet/> (เส้นทางลูกแสดงตรงนี้)
export function AppLayout() {
  return (
    <AuthSessionProvider>
      <NotificationsBridge />
      <Header />
      <main id="main" tabIndex={-1} className="mx-auto max-w-5xl px-4 py-6 focus:outline-none">
        <Outlet />
      </main>
    </AuthSessionProvider>
  )
}
