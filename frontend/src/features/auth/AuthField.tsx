import { useState, type InputHTMLAttributes, type ReactNode } from 'react'
import { clsx } from 'clsx'

interface Props extends Omit<InputHTMLAttributes<HTMLInputElement>, 'className' | 'value'> {
  /** Controlled value — drives the floating-label state. */
  value: string
  label: string
  error?: boolean
  /** Optional element rendered inside the right edge (e.g. password eye). */
  trailing?: ReactNode
}

/**
 * Premium floating-label input used on the auth screens.
 * The label lives inside the field and glides up when focused/filled,
 * keeping the form compact and distinctive.
 */
export function AuthField({ value, label, error = false, trailing, id, type = 'text', ...rest }: Props) {
  const [focused, setFocused] = useState(false)
  const floated = focused || value.length > 0

  return (
    <div className="group relative">
      <div
        className={clsx(
          'pointer-events-none absolute inset-0 rounded-xl border transition-all duration-200',
          error
            ? 'border-red-400/50'
            : focused
              ? 'border-accent-400/70 shadow-glow-sm'
              : 'border-white/10 group-hover:border-white/20',
          focused && !error && 'bg-white/[0.06]',
        )}
      />
      {/* base surface */}
      <div className="pointer-events-none absolute inset-0 rounded-xl bg-white/[0.04]" />

      <input
        {...rest}
        id={id}
        type={type}
        value={value}
        placeholder=" "
        onFocus={() => setFocused(true)}
        onBlur={() => setFocused(false)}
        className={clsx(
          'peer relative z-10 h-[54px] w-full rounded-xl bg-transparent px-3.5 pb-[9px] pt-[25px] text-sm leading-tight text-slate-100 caret-accent-400 outline-none',
          trailing && 'pr-12',
          'placeholder-transparent',
        )}
      />

      <label
        htmlFor={id}
        className={clsx(
          'pointer-events-none absolute z-20 origin-left select-none transition-all duration-200 ease-out',
          floated
            ? clsx('left-3.5 top-[7px] text-[10px] font-semibold uppercase tracking-wider', error ? 'text-red-300' : 'text-accent-400')
            : 'left-3.5 top-1/2 -translate-y-1/2 text-sm text-slate-500',
        )}
      >
        {label}
      </label>

      {trailing && (
        <div className="absolute right-3 top-1/2 z-20 -translate-y-1/2">{trailing}</div>
      )}
    </div>
  )
}

/** Compact password visibility toggle for AuthField's trailing slot. */
export function PasswordToggle({
  visible,
  onToggle,
}: {
  visible: boolean
  onToggle: () => void
}) {
  return (
    <button
      type="button"
      onClick={onToggle}
      className="rounded-lg p-1.5 text-slate-500 transition hover:bg-white/[0.06] hover:text-slate-300"
      aria-label={visible ? 'Hide password' : 'Show password'}
      tabIndex={-1}
    >
      {visible ? (
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
          <path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24" />
          <path d="M1 1l22 22" />
        </svg>
      ) : (
        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="1.8" strokeLinecap="round" strokeLinejoin="round">
          <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z" />
          <circle cx="12" cy="12" r="3" />
        </svg>
      )}
    </button>
  )
}
