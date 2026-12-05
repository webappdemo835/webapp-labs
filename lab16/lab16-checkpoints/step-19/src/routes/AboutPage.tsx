import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'


export function AboutPage() {
  const { t } = useTranslation()
  // ชื่อหน้า: แก้ <title> ตัวเดียวที่ index.html มีอยู่แล้ว (เรนเดอร์ <title> ในคอมโพเนนต์ทำให้มี <title> สองตัวใน head)
  useDocumentTitle(t('about.title'), '')
  return (
    <>
      {/* React 19: <meta>/<link> ที่ render ในคอมโพเนนต์ถูกยกไปไว้ใน <head> ให้เอง */}
      <PublicShell
        landmark={false}
      >
        <h1 className="mb-3 text-2xl font-semibold">{t('about.heading')}</h1>
        <p className="mb-3">{t('about.body')}</p>
        <p>
          <Link to="/login" className="text-brand-700 underline">
            {t('about.cta')}
          </Link>
        </p>
      </PublicShell>
    </>
  )
}
