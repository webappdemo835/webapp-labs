import i18n from 'i18next'
import { initReactI18next } from 'react-i18next'
import en from '../locales/en.json'
import th from '../locales/th.json'
import { useUiStore } from '../stores/uiStore.ts'

// แหล่งข้อมูลภาษาเดียว = ค่าใน Zustand ที่ persist: อ่านค่าตอนเริ่ม (ค่าเสียใน localStorage ถูก store ตรวจแล้ว → 'th')
// เปลี่ยนภาษาที่ store แล้ว subscribe ตามมา → i18next + <html lang> ไม่มีสองแหล่งแย่งกัน
const initial = useUiStore.getState().language

void i18n.use(initReactI18next).init({
  resources: { th: { translation: th }, en: { translation: en } },
  lng: initial,
  fallbackLng: 'th',
  initAsync: false,
  interpolation: { escapeValue: false }, // React ป้องกัน XSS ตอน render อยู่แล้ว
})
document.documentElement.lang = initial

useUiStore.subscribe((state, prev) => {
  if (state.language === prev.language) return
  void i18n.changeLanguage(state.language)
  document.documentElement.lang = state.language
})

export default i18n
