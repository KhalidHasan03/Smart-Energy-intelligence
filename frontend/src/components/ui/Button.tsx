import { clsx } from 'clsx'
import type { ButtonHTMLAttributes, ReactNode } from 'react'

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'soft'
type Size = 'xs' | 'sm' | 'md'

interface Props extends ButtonHTMLAttributes<HTMLButtonElement> {
  variant?: Variant
  size?: Size
  loading?: boolean
  children: ReactNode
}

const variants: Record<Variant, string> = {
  primary:
    'bg-accent-400 text-midnight-900 font-semibold hover:bg-accent-300 focus-visible:ring-accent-400/50 shadow-glow-sm hover:shadow-glow disabled:bg-accent-400/40',
  soft:
    'bg-accent-400/10 text-accent-300 border border-accent-400/25 hover:bg-accent-400/15 hover:border-accent-400/40 focus-visible:ring-accent-400/40',
  secondary:
    'bg-panel text-ink2 border border-line hover:bg-card hover:text-ink focus-visible:ring-line',
  ghost:
    'text-ink3 hover:bg-panel hover:text-ink focus-visible:ring-line',
  danger:
    'bg-red-500/90 text-white hover:bg-red-500 focus-visible:ring-red-400/50',
}

const sizes: Record<Size, string> = {
  xs: 'px-2 py-1 text-[11px]',
  sm: 'px-3 py-1.5 text-xs',
  md: 'px-4.5 py-2.5 text-sm',
}

export function Button({
  variant = 'primary',
  size = 'md',
  loading = false,
  className,
  children,
  disabled,
  ...rest
}: Props) {
  return (
    <button
      className={clsx(
        'inline-flex select-none items-center justify-center gap-1.5 rounded-xl font-medium tracking-tight transition-all duration-150 focus:outline-none focus-visible:ring-2 active:scale-[0.97] disabled:cursor-not-allowed disabled:opacity-55',
        variants[variant],
        sizes[size],
        className,
      )}
      disabled={disabled || loading}
      {...rest}
    >
      {loading && (
        <span className="h-3.5 w-3.5 animate-spin rounded-full border-2 border-current border-t-transparent" />
      )}
      {children}
    </button>
  )
}
