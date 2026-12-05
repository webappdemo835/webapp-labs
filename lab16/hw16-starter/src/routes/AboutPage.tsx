import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'

// URL ใน canonical / Open Graph / JSON-LD ใช้ https://example.com เป็นต้นทางโปรดักชันสมมติ (ตัวอย่างรูปแบบ URL เท่านั้น)
// 127.0.0.1 ไม่มีทางถูก crawler ภายนอกเข้าถึง จึงไม่ใช่ URL ที่ใส่ในแท็กเหล่านี้
const ORIGIN = 'https://example.com'

export function AboutPage() {
  const { t } = useTranslation()
  // ชื่อหน้า: แก้ <title> ตัวเดียวที่ index.html มีอยู่แล้ว (เรนเดอร์ <title> ในคอมโพเนนต์ทำให้มี <title> สองตัวใน head)
  useDocumentTitle(t('about.title'), '')
  const jsonLd = {
    '@context': 'https://schema.org',
    '@graph': [
      { '@type': 'WebSite', name: 'taskboard', url: `${ORIGIN}/` },
      { '@type': 'Organization', name: 'taskboard', url: `${ORIGIN}/` },
    ],
  }
  return (
    <>
      {/* React 19: <meta>/<link> ที่ render ในคอมโพเนนต์ถูกยกไปไว้ใน <head> ให้เอง */}
      <meta name="description" content={t('about.description')} />
      <link rel="canonical" href={`${ORIGIN}/about`} />
      <meta property="og:title" content={t('about.title')} />
      <meta property="og:description" content={t('about.description')} />
      <meta property="og:type" content="website" />
      <meta property="og:url" content={`${ORIGIN}/about`} />
      <script type="application/ld+json">{JSON.stringify(jsonLd)}</script>
      <PublicShell
        landmark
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
