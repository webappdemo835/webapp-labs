import { Link } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'


export function AboutPage() {
  // ชื่อหน้า: แก้ <title> ตัวเดียวที่ index.html มีอยู่แล้ว (เรนเดอร์ <title> ในคอมโพเนนต์ทำให้มี <title> สองตัวใน head)
  useDocumentTitle("เกี่ยวกับ taskboard", '')
  return (
    <>
      {/* React 19: <meta>/<link> ที่ render ในคอมโพเนนต์ถูกยกไปไว้ใน <head> ให้เอง */}
      <PublicShell
        landmark={false}
      >
        <h1 className="mb-3 text-2xl font-semibold">เกี่ยวกับ taskboard</h1>
        <p className="mb-3">taskboard เป็นแอปจัดการงานของทีม: สร้างงาน กรองตามสถานะ และเปลี่ยนสถานะได้ตามสิทธิ์ของผู้ใช้</p>
        <p>
          <Link to="/login" className="text-brand-700 underline">เข้าสู่ระบบเพื่อใช้งาน</Link>
        </p>
      </PublicShell>
    </>
  )
}
