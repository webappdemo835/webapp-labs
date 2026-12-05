import { afterEach, beforeEach, vi } from 'vitest'
import { cleanup } from '@testing-library/react'
import '@testing-library/jest-dom/vitest'
import { resetSessionForTests } from '../api/session.ts'
import { useUiStore } from '../stores/uiStore.ts'
import i18n from '../i18n/i18n.ts'

// ไม่ใช้ Vitest globals → Testing Library ไม่ cleanup ให้เอง: ทำเองที่นี่
afterEach(() => {
  cleanup()
  vi.unstubAllGlobals()
  vi.restoreAllMocks()
})

// แยกสถานะระหว่างเทสต์ (กันเทสต์พึ่งกัน): รีเซ็ตเซสชัน, localStorage, store, ภาษา
beforeEach(async () => {
  resetSessionForTests()
  localStorage.clear()
  useUiStore.setState({ toasts: [], sidebarOpen: false, language: 'th' })
  await i18n.changeLanguage('th')
})
