import type { Paginated, ProblemDetails, Task } from './types.ts'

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

function isLinks(x: unknown): boolean {
  return (
    isRecord(x) &&
    typeof x.first === 'string' &&
    typeof x.last === 'string' &&
    (x.prev === null || typeof x.prev === 'string') &&
    (x.next === null || typeof x.next === 'string')
  )
}

function isOptionalNumber(v: unknown): boolean {
  return v === undefined || v === null || typeof v === 'number'
}

function isMeta(x: unknown): boolean {
  return (
    isRecord(x) &&
    typeof x.current_page === 'number' &&
    typeof x.last_page === 'number' &&
    typeof x.per_page === 'number' &&
    typeof x.total === 'number' &&
    isOptionalNumber(x.from) &&
    isOptionalNumber(x.to) &&
    (x.path === undefined || typeof x.path === 'string')
  )
}

export function isPaginatedTasks(x: unknown): x is Paginated<Task> {
  return (
    isRecord(x) &&
    Array.isArray(x.data) &&
    x.data.every(isTask) &&
    isLinks(x.links) &&
    isMeta(x.meta)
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
