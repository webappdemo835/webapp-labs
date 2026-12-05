import { useState } from 'react'
import Header from './components/Header.jsx'
import TokenForm from './components/TokenForm.jsx'
import FilterBar from './components/FilterBar.jsx'
import TaskLoader from './components/TaskLoader.jsx'

function App() {
  const [draftToken, setDraftToken] = useState('')
  const [appliedToken, setAppliedToken] = useState('')
  const [filter, setFilter] = useState('all')
  const [revision, setRevision] = useState(0) // เพิ่มทุกครั้งที่ส่ง token, ล้างช่อง หรือลองใหม่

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

  return (
    <div className="app">
      <Header />
      <TokenForm draft={draftToken} onDraftChange={handleDraftChange} onSubmit={handleSubmit} />
      <FilterBar value={filter} onChange={setFilter} />
      <TaskLoader
        key={`${filter}|${revision}`}
        filter={filter}
        token={appliedToken}
        onRetry={() => setRevision((n) => n + 1)}
      />
    </div>
  )
}

export default App
