import { useSearchParams } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

export function LoginPage() {
  const [params] = useSearchParams()
  useDocumentTitle("เข้าสู่ระบบ")
  useNoindex()
  return (
    <PublicShell>
      <h1 className="mb-4 text-2xl font-semibold">เข้าสู่ระบบ</h1>
      {params.get('expired') === '1' ? (
        <p role="status" className="mb-4 rounded-md border border-amber-700 bg-amber-50 px-3 py-2 text-amber-900">เซสชันหมดอายุ กรุณาเข้าสู่ระบบอีกครั้ง</p>
      ) : null}
      <p>ยังไม่มีฟอร์มเข้าสู่ระบบ — ทำในขั้น 6</p>
    </PublicShell>
  )
}
