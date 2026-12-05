import { useTranslation } from 'react-i18next'

// ภาษาที่ใช้อยู่ ('th' | 'en') — ใช้กับ Intl (วันที่/ตัวเลข) ให้ตรงกับภาษาของ UI
export function useLanguage(): 'th' | 'en' {
  return useTranslation().i18n.language === 'en' ? 'en' : 'th'
}
