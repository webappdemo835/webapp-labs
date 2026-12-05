import { useEffect } from 'react'
import { useTranslation } from 'react-i18next'
import { useUiStore, type Toast } from '../stores/uiStore.ts'

const AUTO_DISMISS_MS = 6000

function ToastItem({ toast }: { toast: Toast }) {
  const dismiss = useUiStore((s) => s.dismissToast) // selector ทีละค่า: re-render เฉพาะเมื่อค่านั้นเปลี่ยน
  const { t } = useTranslation()
  useEffect(() => {
    const timer = window.setTimeout(() => dismiss(toast.id), AUTO_DISMISS_MS)
    return () => window.clearTimeout(timer)
  }, [dismiss, toast.id])
  const color = toast.kind === 'error' ? 'border-red-700 bg-red-50 text-red-900' : toast.kind === 'success' ? 'border-green-700 bg-green-50 text-green-900' : 'border-sky-700 bg-sky-50 text-sky-900'
  return (
    <li className={`flex items-start justify-between gap-3 rounded-md border-l-4 px-4 py-3 shadow ${color}`}>
      <span>{toast.message}</span>
      <button
        type="button"
        onClick={() => dismiss(toast.id)}
        aria-label={t('toast.dismiss')}
        className="rounded px-1 text-lg leading-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-brand-600"
      >
        ×
      </button>
    </li>
  )
}

// aria-live="polite": เครื่องอ่านหน้าจอประกาศข้อความใหม่โดยไม่ขัดจังหวะ
export function Toasts() {
  const toasts = useUiStore((s) => s.toasts)
  return (
    <ul aria-live="polite" className="fixed right-4 bottom-4 z-50 flex w-80 max-w-[calc(100vw-2rem)] flex-col gap-2">
      {toasts.map((toast) => (
        <ToastItem key={toast.id} toast={toast} />
      ))}
    </ul>
  )
}
