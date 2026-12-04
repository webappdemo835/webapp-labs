import { useTranslation } from 'react-i18next'

// ข้อผิดพลาดของช่อง: type 'server' = ข้อความไทยจาก Laravel (ใช้ตรง ๆ ไม่แปล); อื่น ๆ = key จาก Zod ที่ต้องแปลตามภาษาที่เลือก
export interface FieldErrorLike {
  type?: string
  message?: string
}

export function useFieldMessage(error?: FieldErrorLike): string | undefined {
  const { t } = useTranslation()
  if (!error?.message) return undefined
  return error.type === 'server' ? error.message : t(error.message)
}
