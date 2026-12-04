import { useTranslation } from 'react-i18next'
import { TaskForm } from '../features/tasks/TaskForm.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

export function NewTaskPage() {
  const { t } = useTranslation()
  useDocumentTitle(t('tasks.new'))
  useNoindex()
  return (
    <>
      <h1 className="mb-4 text-2xl font-semibold">{t('tasks.new')}</h1>
      <TaskForm />
    </>
  )
}
