// ตัวอย่างที่ทำให้ดู: ชนิด Task (ครบ 8 ฟิลด์) — ที่เหลือ (Paginated<T>, ProblemDetails) เขียนเองตามตารางใน README
export type TaskStatus = 'todo' | 'doing' | 'done'

export interface Task {
  id: number
  project_id: number
  title: string
  status: TaskStatus
  assignee_id: number | null
  due_date: string | null
  created_at: string
  updated_at: string
}
