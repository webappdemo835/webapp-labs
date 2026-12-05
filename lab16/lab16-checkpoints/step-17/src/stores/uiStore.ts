import { create } from 'zustand'
import { createJSONStorage, persist } from 'zustand/middleware'

export type Language = 'th' | 'en'
export type ToastKind = 'success' | 'error' | 'info'
export interface Toast {
  id: number
  kind: ToastKind
  message: string
}

interface UiState {
  toasts: Toast[]
  sidebarOpen: boolean
  language: Language
  pushToast: (kind: ToastKind, message: string) => number
  dismissToast: (id: number) => void
  toggleSidebar: () => void
  setLanguage: (language: Language) => void
  reset: () => void
}

export function isLanguage(x: unknown): x is Language {
  return x === 'th' || x === 'en'
}

let nextToastId = 1

// state ร่วมฝั่งไคลเอนต์เท่านั้น (toast, เมนูข้าง, ภาษา) — ห้ามเก็บข้อมูลที่มาจาก API ที่นี่ (ใช้ TanStack Query)
// persist เก็บเฉพาะค่ากำหนดที่ไม่ลับลง localStorage (partialize): ไม่เก็บ toast, ไม่เก็บ token/ข้อมูลผู้ใช้
export const useUiStore = create<UiState>()(
  persist(
    (set) => ({
      toasts: [],
      sidebarOpen: false,
      language: 'th',
      pushToast: (kind, message) => {
        const id = nextToastId++
        set((s) => ({ toasts: [...s.toasts, { id, kind, message }] }))
        return id
      },
      dismissToast: (id) => set((s) => ({ toasts: s.toasts.filter((t) => t.id !== id) })),
      toggleSidebar: () => set((s) => ({ sidebarOpen: !s.sidebarOpen })),
      setLanguage: (language) => set({ language }),
      reset: () => set({ toasts: [], sidebarOpen: false }), // ไม่ล้างภาษา: เป็นค่ากำหนดของเครื่อง ไม่ใช่ของตัวตน
    }),
    {
      name: 'taskboard-ui',
      storage: createJSONStorage(() => localStorage),
      partialize: (s) => ({ language: s.language, sidebarOpen: s.sidebarOpen }),
      // ค่าใน localStorage ที่ผิดรูปแบบ (เช่น language: 'xx') → ใช้ค่าเริ่มต้น แทนที่จะเชื่อค่านั้น
      merge: (persisted, current) => {
        const p = (typeof persisted === 'object' && persisted !== null ? persisted : {}) as Record<string, unknown>
        return {
          ...current,
          language: isLanguage(p.language) ? p.language : current.language,
          sidebarOpen: typeof p.sidebarOpen === 'boolean' ? p.sidebarOpen : current.sidebarOpen,
        }
      },
    },
  ),
)
