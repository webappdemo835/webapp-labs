import { useTranslation } from 'react-i18next'
import { Button } from '../../components/ui/Button.tsx'

export function Pagination({ page, lastPage, onPage }: { page: number; lastPage: number; onPage: (p: number) => void }) {
  const { t } = useTranslation()
  if (lastPage <= 1) return null
  return (
    <nav aria-label={t('tasks.pagination')} className="mt-4 flex items-center gap-3">
      <Button variant="secondary" disabled={page <= 1} onClick={() => onPage(page - 1)}>
        {t('common.prev')}
      </Button>
      <span>{t('tasks.page', { current: page, last: lastPage })}</span>
      <Button variant="secondary" disabled={page >= lastPage} onClick={() => onPage(page + 1)}>
        {t('common.next')}
      </Button>
    </nav>
  )
}
