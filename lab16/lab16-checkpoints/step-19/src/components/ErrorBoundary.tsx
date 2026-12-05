import { useQueryErrorResetBoundary } from '@tanstack/react-query'
import { Component, useState, type ErrorInfo, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from './ui/Button.tsx'

interface BoundaryProps {
  children: ReactNode
  fallback: (error: Error) => ReactNode
}
interface BoundaryState {
  error: Error | null
}

// Error Boundary ต้องเป็นคลาส: จับเฉพาะ error ตอน render/lifecycle ของลูก
// ไม่จับ: event handler (onClick), โค้ด async (fetch/setTimeout), error ของตัว boundary เอง
export class ErrorBoundary extends Component<BoundaryProps, BoundaryState> {
  state: BoundaryState = { error: null }

  static getDerivedStateFromError(error: Error): BoundaryState {
    return { error }
  }

  componentDidCatch(error: Error, info: ErrorInfo): void {
    // บันทึกสำหรับนักพัฒนา (ผู้ใช้เห็นข้อความทั่วไปเท่านั้น ไม่เห็น stack)
    console.error('ErrorBoundary จับได้:', error.message, info.componentStack)
  }

  render(): ReactNode {
    return this.state.error ? this.props.fallback(this.state.error) : this.props.children
  }
}

// ปุ่ม "ลองใหม่": ตั้ง hasError=false อย่างเดียวขณะต้นเหตุยังอยู่ = โยนซ้ำทันที
// จึง remount ลูกด้วย key ใหม่ (state ของลูกเริ่มใหม่) และรีเซ็ต query ที่ล้มก่อน (throwOnError)
export function ListBoundary({ children }: { children: ReactNode }) {
  const { reset } = useQueryErrorResetBoundary()
  const [attempt, setAttempt] = useState(0)
  const { t } = useTranslation()
  return (
    <ErrorBoundary
      key={attempt}
      fallback={() => (
        <div role="alert" className="rounded-md border border-red-700 bg-red-50 p-4 text-red-900">
          <p className="mb-3">
            {t('boundary.message')}
          </p>
          <Button
            onClick={() => {
              reset()
              setAttempt((n) => n + 1)
            }}
          >
            {t('boundary.retry')}
          </Button>
        </div>
      )}
    >
      {children}
    </ErrorBoundary>
  )
}
