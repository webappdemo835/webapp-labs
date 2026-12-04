import * as z from 'zod'
import { M } from '../validation/messages.ts'

// ข้อความผิดพลาดเป็น key (แปลที่ Field) — ช่องว่าง = required (abort: true หยุดไม่ไปตรวจรูปแบบอีเมลต่อ)
export const loginSchema = z.object({
  email: z.string().min(1, { error: M.required, abort: true }).pipe(z.email({ error: M.email })),
  password: z.string().min(1, { error: M.required }),
})
export type LoginValues = z.infer<typeof loginSchema>
