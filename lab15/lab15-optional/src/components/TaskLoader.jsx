import { useTasks } from '../useTasks.js'
import TaskList from './TaskList.jsx'

// แสดงผลตามสถานะ idle / loading / error / empty / success
function TaskLoader({ filter, token, onRetry, onChangeStatus }) {
  const state = useTasks(filter, token)
  switch (state.status) {
    case 'idle':
      return <p className="notice">ใส่ token แล้วกด "ส่ง token"</p>
    case 'loading':
      return <p className="notice">กำลังโหลด…</p>
    case 'error':
      return (
        <div className="notice notice-error">
          <p role="alert">{state.message}</p>
          <button type="button" onClick={onRetry}>
            ลองใหม่
          </button>
        </div>
      )
    case 'empty':
      return <p className="notice">ยังไม่มีงานในหมวดนี้</p>
    case 'success':
      return (
        <>
          <p className="summary">แสดง {state.tasks.length} งาน</p>
          <TaskList tasks={state.tasks} onChangeStatus={onChangeStatus} />
        </>
      )
    default:
      return null
  }
}

export default TaskLoader
