import { useEffect } from 'react'

// หน้าที่ต้องล็อกอิน/ไม่พบหน้า: ใส่ <meta name="robots" content="noindex"> ด้วย JavaScript หลัง routing
// app shell (index.html) ต้องไม่มี noindex ในไฟล์ต้นทาง ไม่งั้นหน้าสาธารณะอย่าง /about จะถูกกันออกจากดัชนีไปด้วย
export function useNoindex(): void {
  useEffect(() => {
    const meta = document.createElement('meta')
    meta.name = 'robots'
    meta.content = 'noindex'
    document.head.appendChild(meta)
    return () => meta.remove() // ออกจากหน้านี้ = ถอดออก (ไม่ค้างไปหน้าสาธารณะ)
  }, [])
}
