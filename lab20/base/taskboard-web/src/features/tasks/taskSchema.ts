import * as z from 'zod'
import { M } from '../validation/messages.ts'

// ตรวจฝั่งไคลเอนต์เพื่อ UX เท่านั้น — เซิร์ฟเวอร์ยังเป็นด่านจริง (ชื่อซ้ำในโครงการตรวจได้เฉพาะเซิร์ฟเวอร์ → 422)
// ค่าในฟอร์มเป็นสตริงทั้งหมด (ไม่ใช้ coerce/transform) แล้วแปลงเป็นตัวเลขตอนส่ง
// รหัสจำนวนเต็มบวกในรูปสตริง และแปลงเป็นตัวเลขได้แม่นยำ (Number('99999999999999999999') ไม่ใช่จำนวนเต็มปลอดภัย)
const isPositiveId = (v: string) => /^[1-9]\d*$/.test(v) && Number.isSafeInteger(Number(v))
// assigneeId: '' = ยังไม่มอบหมาย; ไม่ว่างต้องเป็นรหัสแบบเดียวกัน
const isOptionalId = (v: string) => v === '' || isPositiveId(v)

export const taskSchema = z.object({
  title: z
    .string()
    .refine((v) => v.trim().length > 0, { error: M.titleRequired, abort: true })
    .max(100, { error: M.titleMax }),
  // เลือกจาก select: ต้องเป็นจำนวนเต็มบวกในรูปสตริง (ว่าง/ตัวอักษร/0 ไม่ผ่าน) แล้วค่อยแปลงเป็นตัวเลขตอนส่ง
  projectId: z.string().refine(isPositiveId, { error: M.projectRequired }),
  assigneeId: z.string().refine(isOptionalId, { error: M.assigneeInvalid }),
  // ว่าง (ไม่ระบุ) หรือวันที่ ISO ที่มีอยู่จริง (z.iso.date ปฏิเสธ 2026-99-99 และ 2026-02-30)
  dueDate: z.union([z.literal(''), z.iso.date()], { error: M.dueDate }),
})
export type TaskFormValues = z.infer<typeof taskSchema>
