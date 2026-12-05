// ส่วน B ขั้น 11-12 เท่านั้น (state ในหน่วยความจำ) — ลบทิ้งในขั้น 18
// props: onAdd(title) เรียกเมื่อชื่อผ่านการตรวจ (ไม่ว่าง, ไม่เกิน 100 ตัวอักษร)
import { useState } from 'react'

function TaskForm({ onAdd }) {
  const [title, setTitle] = useState('')
  const [error, setError] = useState('')

  function handleSubmit(e) {
    e.preventDefault()
    // TODO: ตรวจชื่อ (trim แล้วว่าง/ยาวเกิน 100 -> setError(...) แล้ว return), เรียก onAdd(...) แล้วล้างช่อง
    void onAdd
    void setError
  }

  return (
    <form className="panel task-form" onSubmit={handleSubmit}>
      <label htmlFor="new-title">ชื่องานใหม่</label>
      <div className="row">
        <input id="new-title" type="text" value={title} onChange={(e) => setTitle(e.target.value)} />
        <button type="submit">เพิ่มงาน</button>
      </div>
      {error !== '' && <p className="field-error">{error}</p>}
    </form>
  )
}

export default TaskForm
