import { Link } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

// เส้นทางที่ไม่มี: SPA ตอบ HTTP 200 พร้อม app shell แล้วแสดงข้อความนี้ (soft 404) → ใส่ noindex หลัง routing
export function NotFoundPage() {
  useDocumentTitle("ไม่พบหน้านี้")
  useNoindex()
  return (
    <PublicShell>
      <h1 className="mb-3 text-2xl font-semibold">ไม่พบหน้านี้</h1>
      <p className="mb-4">ลิงก์อาจผิดหรือหน้านี้ถูกย้ายแล้ว</p>
      <Link to="/tasks" className="text-brand-700 underline">กลับไปรายการงาน</Link>
    </PublicShell>
  )
}
