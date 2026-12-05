import { useState } from 'react'
import { describeError } from '../api.js'

const STATUS_LABEL = { todo: 'ยังไม่เริ่ม', doing: 'กำลังทำ', done: 'เสร็จแล้ว' }

// ชุดเสริม: เมนูเปลี่ยนสถานะ (PATCH) — onChangeStatus(id, status) คืน Promise และ throw เมื่อ API ปฏิเสธ
// ถ้าถูกปฏิเสธ (403/409) ค่าที่ select แสดงยังเป็น task.status ของเซิร์ฟเวอร์ เพราะ state ของรายการไม่เปลี่ยน
function TaskItem({ task, onChangeStatus }) {
  const [rowError, setRowError] = useState('')
  const [busy, setBusy] = useState(false)

  async function handleChange(e) {
    setRowError('')
    setBusy(true)
    try {
      await onChangeStatus(task.id, e.target.value)
    } catch (err) {
      setRowError(describeError(err))
    } finally {
      setBusy(false)
    }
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
        <select aria-label={`สถานะของงาน ${task.id}`} value={task.status} disabled={busy} onChange={handleChange}>
          <option value="todo">ยังไม่เริ่ม</option>
          <option value="doing">กำลังทำ</option>
          <option value="done">เสร็จแล้ว</option>
        </select>
      </div>
      {rowError !== '' && (
        <p className="field-error" role="alert">
          {rowError}
        </p>
      )}
    </li>
  )
}

export default TaskItem
