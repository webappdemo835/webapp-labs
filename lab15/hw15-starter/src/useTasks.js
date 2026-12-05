import { isPaginatedTasks } from './guards.js'
import { useApiGet } from './useApiGet.js'

// ห่อ useApiGet สำหรับรายการงาน: เพิ่มสถานะ empty ที่คำนวณตอน render
export function useTasks(filter, token) {
  const path = `/api/v1/tasks?per_page=50${filter === 'all' ? '' : `&status=${filter}`}`
  const state = useApiGet(path, token, isPaginatedTasks)
  if (state.status !== 'success') return state
  return state.data.data.length === 0 ? { status: 'empty' } : { status: 'success', tasks: state.data.data }
}
