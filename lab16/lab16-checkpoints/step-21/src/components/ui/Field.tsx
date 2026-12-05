import type { InputHTMLAttributes, ReactNode, Ref } from 'react'
import { useFieldMessage, type FieldErrorLike } from './useFieldMessage.ts'

interface FieldProps extends InputHTMLAttributes<HTMLInputElement> {
  label: string
  id: string
  error?: FieldErrorLike
  hint?: ReactNode
  ref?: Ref<HTMLInputElement> // React 19: ref เป็น prop ปกติ — ต้องส่งต่อไปถึง <input> จริง ไม่งั้น setFocus/โฟกัสช่องที่ผิดไม่ทำงาน
}

export function Field({ label, id, error, hint, ref, className = '', ...rest }: FieldProps) {
  const message = useFieldMessage(error)
  const errorId = `${id}-error`
  return (
    <div className="mb-4">
      <label htmlFor={id} className="mb-1 block font-medium text-slate-900">
        {label}
      </label>
      <input
        id={id}
        ref={ref}
        aria-invalid={message ? true : undefined}
        aria-describedby={message ? errorId : undefined}
        className={`block w-full rounded-md border border-slate-500 bg-white px-3 py-2 text-base text-slate-900 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 aria-invalid:border-red-700 ${className}`}
        {...rest}
      />
      {hint ? <p className="mt-1 text-sm text-slate-700">{hint}</p> : null}
      {message ? (
        <p id={errorId} className="mt-1 text-sm font-medium text-red-800">
          {message}
        </p>
      ) : null}
    </div>
  )
}
