import { useSyncExternalStore } from 'react'
import { getAuthState, subscribeAuth, type AuthState } from '../api/session.ts'

// อ่านสถานะ auth จากโมดูลเซสชัน (แหล่งเดียว) — คอมโพเนนต์ re-render เมื่อสถานะเปลี่ยน
export function useAuthState(): AuthState {
  return useSyncExternalStore(subscribeAuth, getAuthState, getAuthState)
}
