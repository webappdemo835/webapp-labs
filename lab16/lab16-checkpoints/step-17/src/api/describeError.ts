import th from '../locales/th.json'
import { ApiError, isAbortError } from './errors.ts'

// แปลงข้อผิดพลาดเป็นข้อความสำหรับผู้ใช้ (ไม่แสดงคำตอบดิบหรือ stack)
// detail ที่เซิร์ฟเวอร์ส่งมา (ไทยอยู่แล้ว) ใช้ตามที่ส่ง ไม่แปลซ้ำ; ข้อความฝั่ง UI มาจากตาราง status -> key
export function describeError(err: unknown): string {
  if (isAbortError(err)) return ''
  if (err instanceof ApiError) {
    if (err.kind === 'network') return th.errors.network
    if (err.kind === 'invalid') return th.errors.invalid
    if (err.status === 429) {
      const seconds = Number(err.retryAfter)
      return err.retryAfter !== null && Number.isFinite(seconds) ? th.errors['429_retry'].replace('{{seconds}}', String(seconds)) : th.errors['429']
    }
    if (err.status === 419) return th.errors['419']
    if (err.problem?.detail && [403, 404, 409].includes(err.status)) return err.problem.detail
    if (err.status === 401) return th.errors['401']
    if (err.status === 403) return th.errors['403']
    if (err.status === 404) return th.errors['404']
    if (err.status === 409) return th.errors['409']
    if (err.status === 422) return th.errors['422']
  }
  return th.errors.unknown
}
