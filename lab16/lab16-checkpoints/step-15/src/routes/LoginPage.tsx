import { useSearchParams } from 'react-router'
import { LoginForm } from '../features/auth/LoginForm.tsx'
import { DebugSessionPanel } from '../components/DebugSessionPanel.tsx'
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
      <div className="max-w-md">
        <LoginForm next={params.get('next')} />
      </div>
      <DebugSessionPanel />
    </PublicShell>
  )
}
