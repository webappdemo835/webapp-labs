import { useTranslation } from 'react-i18next'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'
import { Link } from 'react-router'
import { useAuthSession } from '../features/auth/useAuthSession.ts'
import { Pagination } from '../features/tasks/Pagination.tsx'
import { TaskList } from '../features/tasks/TaskList.tsx'
import { useTaskFilters } from '../features/tasks/useTaskFilters.ts'
import { useTasks } from '../features/tasks/useTasks.ts'
import { useStatusLabel } from '../features/tasks/useStatusLabel.ts'
import { SelectField } from '../components/ui/SelectField.tsx'
import type { TaskStatus } from '../types.ts'
import { CrashTestButton } from '../components/CrashTestButton.tsx'
import { ListBoundary } from '../components/ErrorBoundary.tsx'

const STATUS_OPTIONS: TaskStatus[] = ['todo', 'doing', 'done']

export function TasksPage() {
  const { t } = useTranslation()
  useDocumentTitle(t('tasks.title'))
  useNoindex()
  const { can } = useAuthSession()
  const { filters, setStatus, setPage } = useTaskFilters()
  const query = useTasks(filters)
  const statusLabel = useStatusLabel()
  return (
    <>
      <div className="mb-4 flex flex-wrap items-end justify-between gap-3">
        <div>
          <h1 className="text-2xl font-semibold">{t('tasks.title')}</h1>
          {query.data ? <p className="text-slate-700">{t('tasks.count', { count: query.data.meta.total })}</p> : null}
        </div>
        {can('create') ? (
          <Link to="/tasks/new" className="rounded-md bg-brand-700 px-4 py-2 text-white hover:bg-brand-800 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 focus-visible:ring-offset-2">
            {t('nav.newTask')}
          </Link>
        ) : null}
      </div>
      <div className="max-w-xs">
        <SelectField id="status-filter" label={t('tasks.filterStatus')} value={filters.status} onChange={(e) => setStatus(e.target.value)}>
          <option value="all">{t('tasks.all')}</option>
          {STATUS_OPTIONS.map((s) => (
            <option key={s} value={s}>
              {statusLabel(s)}
            </option>
          ))}
        </SelectField>
      </div>
      <ListBoundary>
        <TaskList filters={filters} />
        <CrashTestButton />
      </ListBoundary>
      {query.data ? <Pagination page={filters.page} lastPage={query.data.meta.last_page} onPage={setPage} /> : null}
    </>
  )
}
