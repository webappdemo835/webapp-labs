import { Outlet } from 'react-router'
import { AuthSessionProvider } from '../features/auth/AuthSessionProvider.tsx'
import { Header } from '../components/Header.tsx'

// layout ของหน้าที่ต้องล็อกอิน: เมนู + <main> + <Outlet/> (เส้นทางลูกแสดงตรงนี้)
export function AppLayout() {
  return (
    <AuthSessionProvider>
      <Header />
      <main id="main" tabIndex={-1} className="mx-auto max-w-5xl px-4 py-6 focus:outline-none">
        <Outlet />
      </main>
    </AuthSessionProvider>
  )
}
