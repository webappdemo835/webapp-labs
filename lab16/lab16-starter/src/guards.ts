import type { Paginated, ProblemDetails, Task, User } from './types.ts'

// ตรวจรูปร่างข้อมูลจาก API ตอนรัน: รับ unknown แล้วแคบลงเป็นชนิดที่ต้องการ
function isRecord(x: unknown): x is Record<string, unknown> {
  return typeof x === 'object' && x !== null && !Array.isArray(x)
}

export function isTask(x: unknown): x is Task {
  return (
    isRecord(x) &&
    typeof x.id === 'number' &&
    typeof x.project_id === 'number' &&
    typeof x.title === 'string' &&
    (x.status === 'todo' || x.status === 'doing' || x.status === 'done') &&
    (x.assignee_id === null || typeof x.assignee_id === 'number') &&
    (x.due_date === null || typeof x.due_date === 'string') &&
    typeof x.created_at === 'string' &&
    typeof x.updated_at === 'string'
  )
}

export function isPaginatedTasks(x: unknown): x is Paginated<Task> {
  return (
    isRecord(x) &&
    Array.isArray(x.data) &&
    x.data.every(isTask) &&
    isRecord(x.links) &&
    isRecord(x.meta) &&
    typeof x.meta.total === 'number'
  )
}

function isStringArray(x: unknown): x is string[] {
  return Array.isArray(x) && x.every((v) => typeof v === 'string')
}

// ตรวจโครงสร้างตามสัญญา: type/title/status บังคับ; detail/instance/errors ตรวจเมื่อมีค่า
// (ตรวจเฉพาะรูปร่างที่แอปใช้ ไม่ใช่ตรวจ schema เต็มของสัญญา เช่น ความยาวหรือรูปแบบวันที่)
export function isProblem(x: unknown): x is ProblemDetails {
  return (
    isRecord(x) &&
    typeof x.type === 'string' &&
    typeof x.title === 'string' &&
    typeof x.status === 'number' &&
    (x.detail === undefined || typeof x.detail === 'string') &&
    (x.instance === undefined || typeof x.instance === 'string') &&
    (x.errors === undefined ||
      (isRecord(x.errors) && Object.values(x.errors).every(isStringArray)))
  )
}

export function isStatusFilter(value: string): value is 'all' | 'todo' | 'doing' | 'done' {
  return value === 'all' || value === 'todo' || value === 'doing' || value === 'done'
}

export function isUser(x: unknown): x is User {
  return (
    isRecord(x) &&
    typeof x.id === 'number' &&
    typeof x.name === 'string' &&
    typeof x.email === 'string' &&
    (x.role === 'admin' || x.role === 'member' || x.role === 'guest')
  )
}

// POST /tasks และ PATCH /tasks/{id} ตอบ { data: Task }
export function isTaskEnvelope(x: unknown): x is { data: Task } {
  return isRecord(x) && isTask(x.data)
}
