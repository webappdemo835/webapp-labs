import { useState } from 'react'
import { ApiError, describeError, sendJson } from '../api.js'

// ชุดเสริม: เพิ่มงานผ่าน API (POST /api/v1/tasks) — เรียกจาก event handler ไม่ใช่ effect
// โปรเจกต์ทั้ง 3 ตั้งไว้ในโค้ด (ตรงกับ seed ของ Laravel)
const PROJECTS = [
  { id: 1, name: 'เว็บร้านของสมชาย' },
  { id: 2, name: 'ระบบลงทะเบียนอบรม' },
  { id: 3, name: 'คู่มือทีม' },
]

function TaskForm({ token, onCreated }) {
  const [title, setTitle] = useState('')
  const [projectId, setProjectId] = useState('')
  const [error, setError] = useState('')
  const [busy, setBusy] = useState(false)

  async function handleSubmit(e) {
    e.preventDefault()
    const trimmed = title.trim()
    if (trimmed === '') return setError('ชื่องานต้องไม่ว่าง')
    if ([...trimmed].length > 100) return setError('ชื่องานยาวเกิน 100 ตัวอักษร')
    if (projectId === '') return setError('เลือกโปรเจกต์ก่อน') // ปฏิเสธสตริงว่างก่อนแปลงเป็นเลข (Number('') ได้ 0)
    setError('')
    setBusy(true)
    try {
      await sendJson('POST', '/api/v1/tasks', token, { project_id: Number(projectId), title: trimmed })
      setTitle('')
      onCreated()
    } catch (err) {
      // 422: แสดงข้อความต่อฟิลด์ใต้ช่อง และคงข้อความที่พิมพ์ไว้
      if (err instanceof ApiError && err.status === 422 && err.problem?.errors?.title) setError(err.problem.errors.title[0])
      else setError(describeError(err))
    } finally {
      setBusy(false)
    }
  }

  return (
    <form className="panel task-form" onSubmit={handleSubmit}>
      <label htmlFor="new-title">ชื่องานใหม่</label>
      <div className="row">
        <select aria-label="โปรเจกต์" value={projectId} onChange={(e) => setProjectId(e.target.value)}>
          <option value="">เลือกโปรเจกต์</option>
          {PROJECTS.map((p) => (
            <option key={p.id} value={String(p.id)}>
              {p.name}
            </option>
          ))}
        </select>
        <input id="new-title" type="text" value={title} onChange={(e) => setTitle(e.target.value)} />
        <button type="submit" disabled={busy}>
          เพิ่มงาน
        </button>
      </div>
      {error !== '' && (
        <p className="field-error" role="alert">
          {error}
        </p>
      )}
    </form>
  )
}

export default TaskForm
