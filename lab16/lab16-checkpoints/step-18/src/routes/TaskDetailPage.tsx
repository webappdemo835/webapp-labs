import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { describeError } from '../api/describeError.ts'
import { ApiError } from '../api/errors.ts'
import { taskQueryOptions } from '../api/queries.ts'
import { Badge } from '../components/ui/Badge.tsx'
import { DeleteTaskButton } from '../features/tasks/DeleteTaskButton.tsx'
import { userName } from '../features/tasks/lookups.ts'
import { useStatusLabel } from '../features/tasks/useStatusLabel.ts'
import { useDocumentTitle } from '../hooks/useDocumentTitle.ts'
import { useNoindex } from '../hooks/useNoindex.ts'

export function TaskDetailPage() {
  const { id } = useParams()
  const taskId = Number(id)
  const statusLabel = useStatusLabel()
  // 404 ของงาน = ข้อความในหน้านี้ (ผู้ใช้แก้ได้); 5xx = ส่งให้ Error Boundary ของ route (throwOnError)
  const query = useQuery({
    ...taskQueryOptions(taskId),
    enabled: Number.isSafeInteger(taskId) && taskId >= 1,
    throwOnError: (error) => error instanceof ApiError && error.status >= 500,
  })
  useDocumentTitle(query.data?.title ?? "รายละเอียดงาน")
  useNoindex()

  if (!Number.isSafeInteger(taskId) || taskId < 1) return <BackLink message={"ไม่พบงานนี้"} />
  if (query.status === 'pending') return <p role="status">กำลังโหลด…</p>
  if (query.status === 'error') return <BackLink message={describeError(query.error)} />
  const task = query.data
  return (
    <article>
      <h1 className="mb-2 text-2xl font-semibold">{task.title}</h1>
      <p className="mb-2">
        <Badge status={task.status} label={statusLabel(task.status)} />
      </p>
      <p className="mb-4 text-slate-700">{userName(task.assignee_id) ?? "ยังไม่มอบหมาย"}</p>
      <div className="flex items-center gap-3">
        <Link to="/tasks" className="text-brand-700 underline">กลับไปรายการงาน</Link>
        <DeleteTaskButton task={task} />
      </div>
    </article>
  )
}

function BackLink({ message }: { message: string }) {
  return (
    <div role="alert">
      <p className="mb-3">{message}</p>
      <Link to="/tasks" className="text-brand-700 underline">กลับไปรายการงาน</Link>
    </div>
  )
}
