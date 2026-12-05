import type { ReactNode, Ref, SelectHTMLAttributes } from 'react'
import { useFieldMessage, type FieldErrorLike } from './useFieldMessage.ts'

interface SelectFieldProps extends SelectHTMLAttributes<HTMLSelectElement> {
  label: string
  id: string
  error?: FieldErrorLike
  children: ReactNode
  ref?: Ref<HTMLSelectElement>
}

export function SelectField({ label, id, error, children, ref, ...rest }: SelectFieldProps) {
  const message = useFieldMessage(error)
  const errorId = `${id}-error`
  return (
    <div className="mb-4">
      <label htmlFor={id} className="mb-1 block font-medium text-slate-900">
        {label}
      </label>
      <select
        id={id}
        ref={ref}
        aria-invalid={message ? true : undefined}
        aria-describedby={message ? errorId : undefined}
        className="block w-full rounded-md border border-slate-500 bg-white px-3 py-2 text-base focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-brand-600 aria-invalid:border-red-700"
        {...rest}
      >
        {children}
      </select>
      {message ? (
        <p id={errorId} className="mt-1 text-sm font-medium text-red-800">
          {message}
        </p>
      ) : null}
    </div>
  )
}
