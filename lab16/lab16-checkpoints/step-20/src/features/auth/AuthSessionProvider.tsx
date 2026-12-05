import { useQuery } from '@tanstack/react-query'
import { useMemo, type ReactNode } from 'react'
import { meQueryOptions } from '../../api/queries.ts'
import type { Task } from '../../types.ts'
import { AuthSessionContext, can, type Action, type AuthSession } from './authSessionContext.ts'

// ให้ผู้ใช้ปัจจุบันและ can() แก่คอมโพเนนต์ใต้ layout ที่ล็อกอินแล้ว (หลีกเลี่ยง prop drilling)
// Context เหมาะกับค่าที่เปลี่ยนไม่บ่อย — ไม่ใช้เก็บรายการงาน
export function AuthSessionProvider({ children }: { children: ReactNode }) {
  const me = useQuery(meQueryOptions)
  const user = me.data
  const value = useMemo<AuthSession | null>(
    () => (user ? { user, can: (action: Action, task?: Task) => can(user, action, task) } : null),
    [user],
  )
  if (value === null) return null // เซสชันกำลังสิ้นสุด: รอ redirect
  return <AuthSessionContext value={value}>{children}</AuthSessionContext>
}
