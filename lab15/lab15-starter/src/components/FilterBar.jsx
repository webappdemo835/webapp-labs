// ส่วน B ขั้น 14: แถบกรองสถานะแบบ controlled; props: value (all | todo | doing | done), onChange(value)
function FilterBar({ value, onChange }) {
  return (
    <div className="filter-bar">
      <label htmlFor="status-filter">สถานะ</label>
      <select id="status-filter" value={value} onChange={(e) => onChange(e.target.value)}>
        <option value="all">ทั้งหมด</option>
        {/* TODO: เพิ่ม option todo / doing / done ตาม taskboard-static/index.html */}
      </select>
    </div>
  )
}

export default FilterBar
