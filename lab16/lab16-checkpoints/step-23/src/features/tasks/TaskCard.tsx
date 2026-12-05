import { useTranslation } from 'react-i18next'
import { Link } from 'react-router'
import { Badge } from '../../components/ui/Badge.tsx'
import { useLanguage } from '../../hooks/useLanguage.ts'
import type { Task } from '../../types.ts'
import type { TaskStatus } from '../../types.ts'
import { useAuthSession } from '../auth/useAuthSession.ts'
import { userName } from './lookups.ts'
import { useStatusLabel } from './useStatusLabel.ts'
import { useUpdateTaskStatus } from './useTasks.ts'

const STATUSES: TaskStatus[] = ['todo', 'doing', 'done']

function formatDate(iso: string, language: 'th' | 'en'): string {
  // วันที่ในข้อมูลเป็น YYYY-MM-DD: ใส่เวลา 12:00 เพื่อไม่ให้เขตเวลาทำให้วันเลื่อน; th-TH แสดงปี พ.ศ. เป็นค่าเริ่มต้น
  return new Intl.DateTimeFormat(language === 'en' ? 'en-US' : 'th-TH', { dateStyle: 'medium' }).format(new Date(`${iso}T12:00:00`))
}

// หนึ่งงานต่อหนึ่งการ์ด: จอแคบเรียงเป็นแนวตั้ง, จอ md ขึ้นไปจัดเป็นแถวแบบตาราง
// stale = รายการนี้ยังเป็นของตัวกรองก่อนหน้า (placeholderData): ห้ามลงมือกับมันจนกว่าผลใหม่จะมา
export function TaskCard({ task, stale = false }: { task: Task; stale?: boolean }) {
  const { t } = useTranslation()
  const language = useLanguage()
  const statusLabel = useStatusLabel()
  const { can } = useAuthSession()
  const update = useUpdateTaskStatus()
  const assignee = userName(task.assignee_id)
  const due = task.due_date ? formatDate(task.due_date, language) : ''
  return (
    <li
      className="grid gap-2 rounded-lg border border-slate-300 bg-white p-4 shadow-sm md:grid-cols-[1fr_9rem_9rem_10rem] md:items-center md:gap-4"
    >
      <div>
        <Link to={`/tasks/${task.id}`} className="font-medium text-brand-700 underline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600">
          {task.title}
        </Link>
      </div>
      <div>
        <Badge status={task.status} label={statusLabel(task.status)} />
      </div>
      <div className="text-sm text-slate-700">
        {assignee ?? t('tasks.unassigned')}
        {task.due_date ? <span className="block">{t('tasks.due', { date: due })}</span> : null}
      </div>
      <div>
        <label className="sr-only" htmlFor={`status-${task.id}`}>
          {t('tasks.changeStatus', { title: task.title })}
        </label>
        <select
          id={`status-${task.id}`}
          value={task.status}
          disabled={stale || !can('update', task) || update.isPending}
          onChange={(e) => {
            const next = STATUSES.find((s) => s === e.target.value)
            if (next) update.mutate({ id: task.id, status: next })
          }}
          className="w-full rounded-md border border-slate-500 bg-white px-2 py-1 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 disabled:opacity-60"
        >
          {STATUSES.map((s) => (
            <option key={s} value={s}>
              {statusLabel(s)}
            </option>
          ))}
        </select>
      </div>
    </li>
  )
}
