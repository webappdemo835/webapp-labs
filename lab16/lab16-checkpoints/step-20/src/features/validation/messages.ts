// ข้อความตรวจฟอร์ม 2 แหล่งไม่ปนกัน: Zod ให้ "key" แปลภาษา (สคีมาอยู่นอกคอมโพเนนต์ ห้ามฝังภาษาเดียว)
// ส่วน 422 จาก Laravel เป็นข้อความไทยตรง ๆ ผ่าน setError(field, { type: 'server', message })
export const M = {
  required: 'validation.required',
  email: 'validation.email',
  titleRequired: 'validation.titleRequired',
  titleMax: 'validation.titleMax',
  projectRequired: 'validation.projectRequired',
  assigneeInvalid: 'validation.assigneeInvalid',
  dueDate: 'validation.dueDate',
}
