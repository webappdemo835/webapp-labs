// ข้อความตรวจฟอร์ม 2 แหล่งไม่ปนกัน: Zod ให้ "key" แปลภาษา (สคีมาอยู่นอกคอมโพเนนต์ ห้ามฝังภาษาเดียว)
// ส่วน 422 จาก Laravel เป็นข้อความไทยตรง ๆ ผ่าน setError(field, { type: 'server', message })
import th from '../../locales/th.json'
export const M = {
  required: th.validation.required,
  email: th.validation.email,
  titleRequired: th.validation.titleRequired,
  titleMax: th.validation.titleMax,
  projectRequired: th.validation.projectRequired,
  assigneeInvalid: th.validation.assigneeInvalid,
  dueDate: th.validation.dueDate,
}
