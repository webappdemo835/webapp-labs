
// แสดงระหว่าง router รัน middleware (requireSession ถามเซิร์ฟเวอร์ว่าใครล็อกอินอยู่) ในการโหลดหน้าครั้งแรก
// ไม่ใส่แล้ว React Router เตือนใน Console และหน้าจอว่างจนกว่า middleware จะเสร็จ
export function AppHydrateFallback() {
  return (
    <p role="status" className="p-6 text-slate-700">กำลังโหลด…</p>
  )
}
