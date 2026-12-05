import { beforeEach, describe, expect, it } from 'vitest'
import { useUiStore } from './uiStore.ts'

describe('useUiStore (Zustand)', () => {
  beforeEach(() => useUiStore.setState({ toasts: [], sidebarOpen: false, language: 'th' }))

  it('pushToast/dismissToast ทำงานโดยไม่ผ่านคอมโพเนนต์', () => {
    const id = useUiStore.getState().pushToast('success', 'สำเร็จ')
    expect(useUiStore.getState().toasts).toEqual([{ id, kind: 'success', message: 'สำเร็จ' }])
    useUiStore.getState().dismissToast(id)
    expect(useUiStore.getState().toasts).toEqual([])
  })

  it('persist เก็บเฉพาะค่ากำหนด (ภาษา/เมนูข้าง) ไม่เก็บ toast', () => {
    useUiStore.getState().setLanguage('en')
    useUiStore.getState().pushToast('info', 'ห้ามถูกเก็บ')
    const saved = JSON.parse(localStorage.getItem('taskboard-ui') ?? '{}') as { state: Record<string, unknown> }
    expect(Object.keys(saved.state).sort()).toEqual(['language', 'sidebarOpen'])
  })

  it('ค่าใน localStorage ผิดรูปแบบ → ใช้ค่าเริ่มต้น (th)', async () => {
    localStorage.setItem('taskboard-ui', JSON.stringify({ state: { language: 'xx', sidebarOpen: 'yes' }, version: 0 }))
    await useUiStore.persist.rehydrate()
    expect(useUiStore.getState().language).toBe('th')
    expect(useUiStore.getState().sidebarOpen).toBe(false)
    localStorage.setItem('taskboard-ui', '{ไม่ใช่ json')
    await useUiStore.persist.rehydrate()
    expect(useUiStore.getState().language).toBe('th')
  })
})
