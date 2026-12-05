import { useState } from 'react'
import { ApiError } from '../api/errors.ts'
import { request } from '../api/api.ts'
import { postLogout } from '../api/queries.ts'
import { Button } from './ui/Button.tsx'

// แผงชั่วคราวของ Lab (ขั้น 7): ดูผลคำขอ me / logout ตรง ๆ โดยไม่ผ่าน UI จริง — ถูกแทนด้วย Header จริงในขั้น 9
export function DebugSessionPanel() {
  const [out, setOut] = useState('ยังไม่ได้เรียก')
  async function call(label: string, fn: () => Promise<unknown>) {
    try {
      const body = await fn()
      setOut(`${label}: 2xx ${body === null ? '(ไม่มีเนื้อหา)' : JSON.stringify(body)}`)
    } catch (err) {
      setOut(`${label}: ${err instanceof ApiError ? `${err.status || 'ไม่มีสถานะ'} ${err.message}` : String(err)}`)
    }
  }
  return (
    <section aria-label="debug" className="mt-8 rounded-md border border-dashed border-slate-500 p-4">
      <h2 className="mb-2 font-semibold">ผลตรวจเซสชัน (ชั่วคราว)</h2>
      <div className="mb-2 flex gap-2">
        <Button variant="secondary" onClick={() => void call('GET /auth/me', () => request('/api/v1/auth/me', { onUnauthorized: 'return' }))}>
          เรียก me
        </Button>
        <Button variant="secondary" onClick={() => void call('POST /auth/logout', postLogout)}>
          ออกจากระบบ
        </Button>
      </div>
      <pre className="overflow-x-auto text-sm" aria-live="polite">
        {out}
      </pre>
    </section>
  )
}
