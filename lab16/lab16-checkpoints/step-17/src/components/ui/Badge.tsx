import type { TaskStatus } from '../../types.ts'

const styles: Record<TaskStatus, string> = {
  todo: 'bg-amber-100 text-amber-900',
  doing: 'bg-sky-100 text-sky-900',
  done: 'bg-green-100 text-green-900',
}

// ข้อความสถานะส่งเข้ามาเป็น label (แปลแล้วโดยผู้เรียก) — สีอย่างเดียวไม่พอสื่อความหมาย จึงมีข้อความเสมอ
export function Badge({ status, label }: { status: TaskStatus; label: string }) {
  return <span className={`inline-block rounded-full px-2.5 py-0.5 text-sm font-medium ${styles[status]}`}>{label}</span>
}
