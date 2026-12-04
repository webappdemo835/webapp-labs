import { useTranslation } from 'react-i18next'

// ลิงก์ "ข้ามไปเนื้อหาหลัก": มองเห็นเมื่อได้โฟกัสด้วย Tab (ผู้ใช้คีย์บอร์ดไม่ต้อง Tab ผ่านเมนูทุกหน้า)
export function SkipLink() {
  const { t } = useTranslation()
  return (
    <a
      href="#main"
      className="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-50 focus:rounded-md focus:bg-white focus:px-4 focus:py-2 focus:text-brand-700 focus:ring-2 focus:ring-brand-600"
    >
      {t('a11y.skip')}
    </a>
  )
}
