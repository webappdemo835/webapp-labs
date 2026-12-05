// ส่วน A ขั้น 8: แสดงงาน 1 ชิ้น; props: task = { id, title, status, assignee_id, due_date, ... }
// เงื่อนไข: due_date เป็น null -> "ไม่กำหนด"; assignee_id เป็น null -> "ยังไม่มีผู้รับผิดชอบ"
function TaskItem({ task }) {
  return (
    <li className="task-item">
      <p className="task-title">{task.title}</p>
      {/* TODO: ผู้รับผิดชอบ, กำหนดส่ง, ป้ายสถานะ (class badge badge-<status>), ปุ่ม "ดูรายละเอียด" (ขั้น 9) ตาม taskboard-static/index.html */}
    </li>
  )
}

export default TaskItem
