import { describe, expect, it } from 'vitest'
import i18n from './i18n.ts'
import { useUiStore } from '../stores/uiStore.ts'

describe('i18n: แหล่งภาษาเดียว = store', () => {
  it('เปลี่ยนภาษาที่ store → i18next และ <html lang> ตาม', async () => {
    useUiStore.getState().setLanguage('en')
    await Promise.resolve()
    expect(i18n.language).toBe('en')
    expect(document.documentElement.lang).toBe('en')
    expect(i18n.t('status.todo')).toBe('To do')
  })
  it('key ที่ไม่มีคำแปลแสดงชื่อ key (ตัวตรวจ check-i18n จับก่อนถึงตรงนี้)', () => {
    expect(i18n.t('no.such.key')).toBe('no.such.key')
  })
  it('พหูพจน์: ไทย = _other เสมอ, อังกฤษ = _one/_other', async () => {
    await i18n.changeLanguage('th')
    expect(i18n.t('tasks.count', { count: 1 })).toBe('มี 1 งาน')
    await i18n.changeLanguage('en')
    expect(i18n.t('tasks.count', { count: 1 })).toBe('1 task')
    expect(i18n.t('tasks.count', { count: 3 })).toBe('3 tasks')
  })
})
