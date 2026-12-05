// ชนิดข้อมูลของ API ตามสัญญา openapi.yaml 2.0.0 (ชนิดฝั่งผู้ใช้ของแอปนี้ ไม่ใช่ schema เต็มของคำตอบ)
export type TaskStatus = 'todo' | 'doing' | 'done'
export type Role = 'admin' | 'member' | 'guest'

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

// ผู้ใช้ปัจจุบัน: คำตอบของ GET /api/v1/auth/me และ POST /api/v1/auth/login (openapi-spa-auth.yaml)
export interface User {
  id: number
  name: string
  email: string
  role: Role
}

// สัญญาบังคับ data/links/meta (first/last เป็น string เสมอ); from/to/path เป็นทางเลือก
export interface Paginated<T> {
  data: T[]
  links: { first: string; last: string; prev: string | null; next: string | null }
  meta: {
    current_page: number
    last_page: number
    per_page: number
    total: number
    from?: number | null
    to?: number | null
    path?: string
  }
}

// application/problem+json (RFC 9457): บังคับ type/title/status; errors มีเฉพาะ 422
export interface ProblemDetails {
  type: string
  title: string
  status: number
  detail?: string
  instance?: string
  errors?: Record<string, string[]>
}

// ตัวกรองรายการงาน: ค่าอยู่ใน URL (search params) ไม่ใช่ state
export type StatusFilter = 'all' | TaskStatus
export interface TaskFilters {
  status: StatusFilter
  page: number
}
