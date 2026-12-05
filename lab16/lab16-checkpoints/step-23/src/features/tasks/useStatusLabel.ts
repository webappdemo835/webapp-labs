import { useTranslation } from 'react-i18next'
import type { TaskStatus } from '../../types.ts'

// ข้อความของสถานะ (key เขียนตรง ๆ ทีละตัว เพื่อให้ตัวตรวจ key ค้นเจอ)
export function useStatusLabel(): (status: TaskStatus) => string {
  const { t } = useTranslation()
  return (status) => {
    switch (status) {
      case 'todo':
        return t('status.todo')
      case 'doing':
        return t('status.doing')
      case 'done':
        return t('status.done')
    }
  }
}
