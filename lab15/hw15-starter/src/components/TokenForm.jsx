// ช่อง token แบบ controlled: draft = ค่าที่พิมพ์ (ยังไม่ยิงคำขอ), กดปุ่มจึงส่งขึ้นไปให้ App
function TokenForm({ draft, onDraftChange, onSubmit }) {
  return (
    <form className="panel token-form" onSubmit={onSubmit}>
      <label htmlFor="api-token">API token</label>
      <div className="row">
        <input
          id="api-token"
          type="password"
          autoComplete="off"
          value={draft}
          onChange={(e) => onDraftChange(e.target.value)}
        />
        <button type="submit">ส่ง token</button>
      </div>
    </form>
  )
}

export default TokenForm
