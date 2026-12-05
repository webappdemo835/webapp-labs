import { useContext } from 'react'
import { AuthSessionContext, type AuthSession } from './authSessionContext.ts'

export function useAuthSession(): AuthSession {
  const value = useContext(AuthSessionContext)
  if (value === null) throw new Error('useAuthSession ต้องอยู่ใต้ AuthSessionProvider')
  return value
}
