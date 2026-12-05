import { useTranslation } from 'react-i18next'
import { useAuthSession } from '../features/auth/useAuthSession.ts'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

// TODO (HW16 ข้อ 1): สร้าง Admin Dashboard ของโครงงานตนเองในไฟล์นี้ — อย่างน้อย 3 ส่วน:
//   (ก) ตัวเลขสรุป  (ข) ตารางเรียง/กรองได้  (ค) แถบสัดส่วนด้วย CSS หรือ SVG ธรรมดา (ไม่ติดตั้งไลบรารีกราฟ)
// รองรับ 2 ภาษา (เพิ่ม key ใน src/locales/th.json และ en.json แล้วรัน npm.cmd run check:i18n) และตรวจ a11y ด้วยคีย์บอร์ด
export function Component() {
  const { t } = useTranslation()
  const { user } = useAuthSession()
  useDocumentTitle(t('admin.title'))
  useNoindex()
  if (user.role !== 'admin') {
    return (
      <div role="alert">
        <h1 className="mb-2 text-2xl font-semibold">{t('admin.forbiddenTitle')}</h1>
        <p>{t('admin.forbiddenBody')}</p>
      </div>
    )
  }
  return <h1 className="mb-4 text-2xl font-semibold">{t('admin.title')}</h1>
}
