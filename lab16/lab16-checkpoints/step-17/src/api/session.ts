// โมดูลเซสชันฝั่งไคลเอนต์ (ตัวเดียวทั้งแอป): สถานะ auth + ตัวนับตัวตน + ตัวยกเลิกคำขอของเซสชัน + ฟังก์ชันเก็บกวาดจุดเดียว
// authState: unknown (เพิ่งโหลดหน้า ยังไม่ถามเซิร์ฟเวอร์) · anonymous · authenticated · ending (กำลังเก็บกวาด)
// generation: ตัวนับการเปลี่ยนตัวตนในหน้านี้ ใช้ "ทิ้งคำตอบของตัวตนเก่า" เท่านั้น ไม่ใช้ตัดสินว่าเซสชันหมดอายุ
import { ApiError } from './errors.ts'
import { queryClient } from './queryClient.ts'
import { useUiStore } from '../stores/uiStore.ts'

export type AuthState = 'unknown' | 'anonymous' | 'authenticated' | 'ending'

let state: AuthState = 'unknown'
let generation = 0
let controller = new AbortController()
let navigator: ((to: string) => void) | null = null
const listeners = new Set<() => void>()

export function getAuthState(): AuthState {
  return state
}
export function getGeneration(): number {
  return generation
}
export function getSessionSignal(): AbortSignal {
  return controller.signal
}
export function subscribeAuth(listener: () => void): () => void {
  listeners.add(listener)
  return () => listeners.delete(listener)
}
function set(next: AuthState): void {
  if (state === next) return
  state = next
  listeners.forEach((l) => l())
}

// ให้ router ลงทะเบียนวิธีพาไปหน้าอื่น (หลีกเลี่ยง import วนกับ router)
export function setNavigator(fn: ((to: string) => void) | null): void {
  navigator = fn
}

// me สำเร็จ = ยืนยันตัวตนแล้ว แม้ไม่ได้ล็อกอินในหน้านี้ (รีเฟรช/แท็บใหม่ที่คุกกี้ยังใช้ได้)
export function markAuthenticated(): void {
  set('authenticated')
}
export function markAnonymous(): void {
  if (state !== 'ending') set('anonymous')
}
// login สำเร็จ: ตัวตนใหม่ → ทิ้งคำตอบเก่าที่ค้างอยู่
export function startIdentity(): void {
  abortSessionRequests()
  set('authenticated')
}

function abortSessionRequests(): void {
  controller.abort()
  controller = new AbortController()
  generation += 1
}

function cleanup(): void {
  queryClient.clear() // ไม่ใช้ cancelQueries(): ยกเลิกแล้ว query ย้อนกลับสถานะเดิมและชนกับ me ของ guard — ใช้ AbortSignal แทน
  useUiStore.getState().reset() // toast/เมนูของตัวตนเก่าต้องไม่ไปโผล่ที่ผู้ใช้ถัดไป
}

// เซสชันสิ้นสุดจากฝั่งเซิร์ฟเวอร์ (401 ขณะล็อกอินอยู่): เก็บกวาดครั้งเดียว (idempotent) แล้ว redirect ครั้งเดียวถ้า navigate
export function endSession({ navigate }: { navigate: boolean }): void {
  if (state !== 'authenticated') return
  set('ending')
  abortSessionRequests()
  cleanup()
  set('anonymous')
  if (navigate) navigator?.('/login?expired=1')
}

// ออกจากระบบเอง: abort คำขอค้าง → ส่ง logout และรอให้เสร็จ → เก็บกวาด → จึงเปิดให้ login ใหม่
// (abort ไม่ยกเลิกสิ่งที่เซิร์ฟเวอร์รับไปทำแล้ว และไม่ย้อนผล; คำตอบเก่าที่ไม่ถูก abort อาจพก Set-Cookie ไปทับคุกกี้ของผู้ใช้ใหม่)
// คืน false เมื่อ logout ไม่สำเร็จ (เครือข่ายล้ม/5xx/419): ไม่ถือว่าออกแล้ว ไม่เก็บกวาด ไม่ redirect — ผู้เรียกต้องแจ้งผู้ใช้
// 401 = เซิร์ฟเวอร์ไม่มีเซสชันนี้อยู่แล้ว นับเป็นออกแล้ว
export async function signOut(callLogout: () => Promise<unknown>): Promise<boolean> {
  if (state === 'ending') return true
  set('ending')
  abortSessionRequests()
  try {
    await callLogout()
  } catch (err) {
    if (!(err instanceof ApiError && err.status === 401)) {
      set('authenticated') // เซสชันฝั่งเซิร์ฟเวอร์อาจยังอยู่: ยังเป็นผู้ใช้เดิม
      return false
    }
  }
  cleanup()
  set('anonymous')
  navigator?.('/login')
  return true
}

// ใช้ในเทสต์เท่านั้น
export function resetSessionForTests(): void {
  controller.abort()
  controller = new AbortController()
  generation = 0
  state = 'unknown'
  navigator = null
  listeners.clear()
}
