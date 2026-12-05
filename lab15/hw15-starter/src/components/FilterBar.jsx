function FilterBar({ value, onChange }) {
  return (
    <div className="filter-bar">
      <label htmlFor="status-filter">สถานะ</label>
      <select id="status-filter" value={value} onChange={(e) => onChange(e.target.value)}>
        <option value="all">ทั้งหมด</option>
        <option value="todo">ยังไม่เริ่ม</option>
        <option value="doing">กำลังทำ</option>
        <option value="done">เสร็จแล้ว</option>
      </select>
    </div>
  )
}

export default FilterBar
