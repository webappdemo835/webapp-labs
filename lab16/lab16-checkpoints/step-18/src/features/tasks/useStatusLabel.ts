import type { TaskStatus } from '../../types.ts'

// ข้อความของสถานะ (key เขียนตรง ๆ ทีละตัว เพื่อให้ตัวตรวจ key ค้นเจอ)
export function useStatusLabel(): (status: TaskStatus) => string {
  return (status) => {
    switch (status) {
      case 'todo':
        return "ต้องทำ"
      case 'doing':
        return "กำลังทำ"
      case 'done':
        return "เสร็จแล้ว"
    }
  }
}
