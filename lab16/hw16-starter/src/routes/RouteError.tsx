import { useTranslation } from 'react-i18next'
import { Link, isRouteErrorResponse, useRouteError } from 'react-router'
import { PublicShell } from '../components/PublicShell.tsx'
import { useNoindex } from '../hooks/useNoindex.ts'

// errorElement ของ route: error ตอน render/นำทาง และ error ที่ throw จาก middleware/query (network, 5xx)
export function RouteError() {
  const { t } = useTranslation()
  const error = useRouteError()
  useNoindex()
  const detail = isRouteErrorResponse(error) ? `${error.status} ${error.statusText}` : null
  return (
    <PublicShell>
      <div role="alert">
        <h1 className="mb-3 text-2xl font-semibold">{t('routeError.title')}</h1>
        <p className="mb-2">{t('routeError.body')}</p>
        {detail ? <p className="mb-2 text-sm text-slate-700">{detail}</p> : null}
        <a href="/tasks" className="text-brand-700 underline">
          {t('routeError.reload')}
        </a>
        {' · '}
        <Link to="/about" className="text-brand-700 underline">
          {t('nav.about')}
        </Link>
      </div>
    </PublicShell>
  )
}
