import { TaskForm } from '../features/tasks/TaskForm.tsx'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

export function NewTaskPage() {
  useDocumentTitle("สร้างงานใหม่")
  useNoindex()
  return (
    <>
      <h1 className="mb-4 text-2xl font-semibold">สร้างงานใหม่</h1>
      <TaskForm />
    </>
  )
}
