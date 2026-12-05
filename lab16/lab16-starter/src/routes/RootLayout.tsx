import { Outlet } from 'react-router'

// รากของทุกเส้นทาง: ส่วนที่ต้องมีทุกหน้า (skip link, toast, ย้ายโฟกัสเมื่อเปลี่ยนหน้า)
export function RootLayout() {
  return (
    <>
      <Outlet />
    </>
  )
}
