import { clsx } from 'clsx'
import type { InputHTMLAttributes, SelectHTMLAttributes, TextareaHTMLAttributes } from 'react'
import type { ReactNode } from 'react'

export function Field({
  label,
  error,
  hint,
  children,
}: {
  label?: string
  error?: string
  hint?: string
  children: ReactNode
}) {
  return (
    <div>
      {label && <label className="label">{label}</label>}
      {children}
      {hint && !error && <p className="mt-1 text-xs text-gray-500">{hint}</p>}
      {error && <p className="mt-1 text-xs text-red-600">{error}</p>}
    </div>
  )
}

interface BaseProps {
  error?: boolean
  className?: string
}

export function Input({ error, className, ...rest }: BaseProps & InputHTMLAttributes<HTMLInputElement>) {
  return <input className={clsx('input', error && 'border-red-400', className)} {...rest} />
}

export function Select({ error, className, children, ...rest }: BaseProps & SelectHTMLAttributes<HTMLSelectElement>) {
  return (
    <select className={clsx('input', error && 'border-red-400', className)} {...rest}>
      {children}
    </select>
  )
}

export function Textarea({ error, className, ...rest }: BaseProps & TextareaHTMLAttributes<HTMLTextAreaElement>) {
  return <textarea className={clsx('input', error && 'border-red-400', className)} rows={3} {...rest} />
}
