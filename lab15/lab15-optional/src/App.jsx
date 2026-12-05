import { useState } from 'react'
import Header from './components/Header.jsx'
import TokenForm from './components/TokenForm.jsx'
import FilterBar from './components/FilterBar.jsx'
import TaskForm from './components/TaskForm.jsx'
import TaskLoader from './components/TaskLoader.jsx'
import EffectLogDemo from './components/EffectLogDemo.jsx'
import { sendJson } from './api.js'

function App() {
  const [draftToken, setDraftToken] = useState('')
  const [appliedToken, setAppliedToken] = useState('')
  const [filter, setFilter] = useState('all')
  const [revision, setRevision] = useState(0) // เพิ่มทุกครั้งที่ส่ง token, ล้างช่อง, ลองใหม่ หรือโหลดใหม่

  function handleDraftChange(value) {
    setDraftToken(value)
    if (value === '') {
      setAppliedToken('') // ล้างช่อง = กลับ idle และยกเลิกคำขอที่ค้าง
      setRevision((n) => n + 1)
    }
  }

  function handleSubmit(e) {
    e.preventDefault()
    setAppliedToken(draftToken)
    setRevision((n) => n + 1) // ส่งซ้ำ = คำขอใหม่ (key ไม่มีค่า token)
  }

  function reload() {
    setRevision((n) => n + 1) // key เปลี่ยน = โหลดรายการใหม่
  }

  // PATCH สถานะ: สำเร็จแล้วโหลดรายการใหม่; ถูกปฏิเสธ = throw ให้แถวนั้นแสดงข้อความ
  async function handleChangeStatus(id, status) {
    await sendJson('PATCH', `/api/v1/tasks/${id}`, appliedToken, { status })
    reload()
  }

  return (
    <div className="app">
      <Header />
      <TokenForm draft={draftToken} onDraftChange={handleDraftChange} onSubmit={handleSubmit} />
      <FilterBar value={filter} onChange={setFilter} />
      {appliedToken !== '' && <TaskForm token={appliedToken} onCreated={reload} />}
      {new URLSearchParams(window.location.search).has('effectdemo') && <EffectLogDemo />}
      <TaskLoader
        key={`${filter}|${revision}`}
        filter={filter}
        token={appliedToken}
        onRetry={reload}
        onChangeStatus={handleChangeStatus}
      />
    </div>
  )
}

export default App
