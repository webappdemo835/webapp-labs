import { useTasks } from '../useTasks.js'
import TaskList from './TaskList.jsx'

// ส่วน C ขั้น 18-21: แสดงผลตามสถานะ idle / loading / error / empty / success
// props: filter, token (appliedToken), onRetry
function TaskLoader({ filter, token, onRetry }) {
  const state = useTasks(filter, token)
  switch (state.status) {
    case 'idle':
      return <p className="notice">ใส่ token แล้วกด "ส่ง token"</p>
    case 'loading':
      return <p className="notice">กำลังโหลด…</p>
    // TODO ขั้น 21: case 'error' (ข้อความใน <p role="alert"> + ปุ่ม "ลองใหม่" เรียก onRetry),
    //               case 'empty' ("ยังไม่มีงานในหมวดนี้"), case 'success' (<TaskList tasks={state.tasks} />)
    default:
      void [TaskList, onRetry]
      return null
  }
}

export default TaskLoader
