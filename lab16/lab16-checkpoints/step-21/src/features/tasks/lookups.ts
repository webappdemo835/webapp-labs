// ข้อมูลอ้างอิงของ taskboard (ข้อมูลตั้งต้นของ seeder): API ชุดนี้ยังไม่มี endpoint รายชื่อผู้ใช้/โครงการ จึงกำหนดค่าคงที่ฝั่งหน้าบ้าน
export const PROJECTS: ReadonlyArray<{ id: number; name: string }> = [
  { id: 1, name: 'เว็บร้านของสมชาย' },
  { id: 2, name: 'ระบบลงทะเบียนอบรม' },
  { id: 3, name: 'คู่มือทีม' },
]
export const USERS: ReadonlyArray<{ id: number; name: string }> = [
  { id: 1, name: 'สมชาย' },
  { id: 2, name: 'สมหญิง' },
  { id: 3, name: 'สมศักดิ์' },
  { id: 4, name: 'สมศรี' },
  { id: 5, name: 'สมปอง' },
]
export function userName(id: number | null): string | null {
  return USERS.find((u) => u.id === id)?.name ?? null
}
