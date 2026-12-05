import { Outlet } from 'react-router'
import { SkipLink } from '../components/SkipLink.tsx'
import { useRouteFocus } from '../hooks/useRouteFocus.ts'
import { Toasts } from '../components/Toasts.tsx'

// รากของทุกเส้นทาง: ส่วนที่ต้องมีทุกหน้า (skip link, toast, ย้ายโฟกัสเมื่อเปลี่ยนหน้า)
export function RootLayout() {
  useRouteFocus()
  return (
    <>
      <SkipLink />
      <Outlet />
      <Toasts />
    </>
  )
}
