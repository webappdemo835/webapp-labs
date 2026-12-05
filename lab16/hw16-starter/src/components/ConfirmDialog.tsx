import { useEffect, useRef, type ReactNode } from 'react'
import { useTranslation } from 'react-i18next'
import { Button } from './ui/Button.tsx'

interface ConfirmDialogProps {
  open: boolean
  title: string
  children: ReactNode
  confirmLabel: string
  onConfirm: () => void
  onClose: () => void
}

// <dialog> + showModal(): เบราว์เซอร์จัดการให้ — โฟกัสไม่หลุดออกนอก dialog (พื้นหลัง inert), Esc ปิดได้, ปิดแล้วโฟกัสกลับที่ปุ่มที่เปิด
export function ConfirmDialog({ open, title, children, confirmLabel, onConfirm, onClose }: ConfirmDialogProps) {
  const ref = useRef<HTMLDialogElement>(null)
  const { t } = useTranslation()
  useEffect(() => {
    const dialog = ref.current
    if (!dialog) return
    if (open && !dialog.open) dialog.showModal()
    if (!open && dialog.open) dialog.close()
  }, [open])
  return (
    <dialog
      ref={ref}
      onClose={onClose}
      aria-labelledby="confirm-title"
      className="m-auto w-96 max-w-[calc(100vw-2rem)] rounded-lg border border-slate-400 p-6 backdrop:bg-black/40"
    >
      <h2 id="confirm-title" className="mb-2 text-xl font-semibold">
        {title}
      </h2>
      <div className="mb-4">{children}</div>
      <div className="flex justify-end gap-2">
        {/* autoFocus: โฟกัสเริ่มต้นที่ปุ่มปลอดภัย (ยกเลิก) ไม่ใช่ปุ่มทำลาย */}
        <Button variant="secondary" autoFocus onClick={onClose}>
          {t('common.cancel')}
        </Button>
        <Button variant="danger" onClick={onConfirm}>
          {confirmLabel}
        </Button>
      </div>
    </dialog>
  )
}
