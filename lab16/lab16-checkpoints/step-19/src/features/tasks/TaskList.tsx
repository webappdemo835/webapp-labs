import { useTranslation } from 'react-i18next'
import { describeError } from '../../api/describeError.ts'
import { Button } from '../../components/ui/Button.tsx'
import type { TaskFilters } from '../../types.ts'
import { TaskCard } from './TaskCard.tsx'
import { useTasks } from './useTasks.ts'

// สถานะของรายการดูจากทั้ง status และ data ของ TanStack Query (status บอกผลของการดึงล่าสุด ไม่ได้บอกว่ามีข้อมูลหรือไม่):
// ยังไม่มีข้อมูล + กำลังดึง = loading · ยังไม่มีข้อมูล + ล้ม = error ของการโหลดครั้งแรก
// มีข้อมูล = แสดงรายการ (ว่าง = empty) · มีข้อมูลเดิมแต่ refetch ล้ม (isRefetchError) = แสดงรายการเดิม + แถบแจ้งเตือน
// ข้อมูลที่ค้างจากตัวกรองก่อนหน้า (isPlaceholderData) ติดป้าย "กำลังอัปเดต" จางลง และปิดปุ่มที่ลงมือกับรายการนั้น (stale)
export function TaskList({ filters }: { filters: TaskFilters }) {
  const { t } = useTranslation()
  const query = useTasks(filters)
  const data = query.data

  if (data === undefined) {
    if (query.status === 'error') {
      return (
        <div role="alert" className="rounded-md border border-red-700 bg-red-50 p-4 text-red-900">
          <p className="mb-3">{describeError(query.error, t)}</p>
          <Button variant="secondary" onClick={() => void query.refetch()}>
            {t('common.retry')}
          </Button>
        </div>
      )
    }
    return (
      <p role="status" className="py-6 text-slate-700">
        {t('common.loading')}
      </p>
    )
  }
  const refreshFailed = query.isRefetchError ? (
    <div role="alert" className="mb-3 rounded-md border border-red-700 bg-red-50 p-3 text-red-900">
      <p className="mb-2">{t('tasks.refreshFailed')}</p>
      <Button variant="secondary" onClick={() => void query.refetch()}>
        {t('common.retry')}
      </Button>
    </div>
  ) : null
  if (data.data.length === 0) {
    return (
      <>
        {refreshFailed}
        <p className="py-6 text-slate-700">{t('tasks.empty')}</p>
      </>
    )
  }
  return (
    <>
      {refreshFailed}
      {query.isPlaceholderData ? (
        <p role="status" className="mb-2 text-sm text-slate-700">
          {t('tasks.updating')}
        </p>
      ) : null}
      <ul className={`grid gap-3 ${query.isPlaceholderData ? 'opacity-60' : ''}`} aria-busy={query.isFetching}>
        {data.data.map((task) => (
          <TaskCard key={task.id} task={task} stale={query.isPlaceholderData} />
        ))}
      </ul>
    </>
  )
}
