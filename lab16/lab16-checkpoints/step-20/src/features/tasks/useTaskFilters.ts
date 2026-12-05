import { useSearchParams } from 'react-router'
import { isStatusFilter } from '../../guards.ts'
import type { TaskFilters } from '../../types.ts'

// ตัวกรองอยู่ใน URL (search params) ไม่ใช่ state: แชร์ลิงก์ได้ ปุ่มย้อนกลับทำงานถูก ค่าเสียใน URL → ค่าเริ่มต้น
export function useTaskFilters(): { filters: TaskFilters; setStatus: (s: string) => void; setPage: (p: number) => void } {
  const [params, setParams] = useSearchParams()
  const rawStatus = params.get('status') ?? 'all'
  const rawPage = Number(params.get('page') ?? '1')
  const filters: TaskFilters = {
    status: isStatusFilter(rawStatus) ? rawStatus : 'all',
    page: Number.isSafeInteger(rawPage) && rawPage >= 1 ? rawPage : 1,
  }
  return {
    filters,
    setStatus: (status) => {
      const next = new URLSearchParams(params)
      if (status === 'all') next.delete('status')
      else next.set('status', status)
      next.delete('page') // เปลี่ยนตัวกรอง = กลับหน้า 1
      setParams(next)
    },
    setPage: (page) => {
      const next = new URLSearchParams(params)
      if (page <= 1) next.delete('page')
      else next.set('page', String(page))
      setParams(next)
    },
  }
}
