import type { Task, TaskStatus } from '../types.ts'

interface TaskItemProps {
  task: Task
}

const STATUS_LABEL: Record<TaskStatus, string> = { todo: 'ยังไม่เริ่ม', doing: 'กำลังทำ', done: 'เสร็จแล้ว' }

function TaskItem({ task }: TaskItemProps) {
  function handleDetail() {
    console.log(task.title) // ขั้น 9: event แรก
  }

  return (
    <li className="task-item">
      <p className="task-title">{task.title}</p>
      <p className="task-meta">
        ผู้รับผิดชอบ: {task.assignee_id === null ? 'ยังไม่มีผู้รับผิดชอบ' : `ผู้ใช้ #${task.assignee_id}`} · กำหนดส่ง:{' '}
        {task.due_date === null ? 'ไม่กำหนด' : task.due_date}
      </p>
      <div className="task-actions">
        <span className={`badge badge-${task.status}`}>{STATUS_LABEL[task.status]}</span>
        <button type="button" className="secondary" onClick={handleDetail}>
          ดูรายละเอียด
        </button>
      </div>
    </li>
  )
}

export default TaskItem
