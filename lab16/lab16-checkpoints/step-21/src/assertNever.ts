// ใช้ท้าย switch: ถ้าเพิ่มสถานะใหม่แต่ลืม case, tsc จะ error ที่นี่ (ค่าที่เหลือไม่ใช่ never)
export function assertNever(value: never): never {
  throw new Error(`สถานะที่ไม่รู้จัก: ${JSON.stringify(value)}`)
}
