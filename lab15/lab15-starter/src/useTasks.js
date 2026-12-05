import { isPaginatedTasks } from './guards.js'
import { useApiGet } from './useApiGet.js'

// ส่วน C ขั้น 18: ห่อ useApiGet สำหรับรายการงาน; filter = all | todo | doing | done
export function useTasks(filter, token) {
  const path = `/api/v1/tasks?per_page=50${filter === 'all' ? '' : `&status=${filter}`}`
  const state = useApiGet(path, token, isPaginatedTasks)
  // TODO: ถ้า state.status ไม่ใช่ 'success' คืน state ตามเดิม
  //       ถ้า success แต่ state.data.data ว่าง คืน { status: 'empty' } (คำนวณตอน render ไม่ต้องมี state เพิ่ม)
  //       ไม่เช่นนั้นคืน { status: 'success', tasks: state.data.data }
  return state
}
