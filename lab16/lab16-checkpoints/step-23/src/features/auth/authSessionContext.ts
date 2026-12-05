import { createContext } from 'react'
import type { Task, User } from '../../types.ts'

export type Action = 'create' | 'update' | 'delete'

// สิทธิ์ฝั่งไคลเอนต์ = เพื่อ UX เท่านั้น (ซ่อน/ปิดปุ่ม) — ด่านจริงคือ Policy ของเซิร์ฟเวอร์ (403)
export function can(user: User, action: Action, task?: Task): boolean {
  if (action === 'create') return user.role === 'admin' || user.role === 'member'
  if (action === 'delete') return user.role === 'admin'
  if (!task) return false
  return user.role === 'admin' || (user.role === 'member' && task.assignee_id === user.id)
}

export interface AuthSession {
  user: User
  can: (action: Action, task?: Task) => boolean
}

export const AuthSessionContext = createContext<AuthSession | null>(null)
