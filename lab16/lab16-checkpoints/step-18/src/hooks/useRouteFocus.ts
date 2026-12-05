import { useEffect, useRef } from 'react'
import { useLocation } from 'react-router'

// เปลี่ยนหน้าในแอป SPA เบราว์เซอร์ไม่ย้ายโฟกัสให้ (ต่างจากโหลดหน้าใหม่) ผู้ใช้คีย์บอร์ด/เครื่องอ่านหน้าจอจึงค้างอยู่ที่ลิงก์เดิม
// → ย้ายโฟกัสไปเนื้อหาหลัก (<main tabIndex={-1}>) เมื่อ path เปลี่ยน (ข้ามครั้งแรกที่โหลดหน้า)
export function useRouteFocus(): void {
  const { pathname } = useLocation()
  const first = useRef(true)
  useEffect(() => {
    if (first.current) {
      first.current = false
      return
    }
    document.getElementById('main')?.focus()
  }, [pathname])
}
