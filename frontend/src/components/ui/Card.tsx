import { clsx } from 'clsx'
import type { ReactNode } from 'react'

export { EmptyState } from './EmptyState'

export function Card({
  children,
  className,
  interactive = false,
}: {
  children: ReactNode
  className?: string
  interactive?: boolean
}) {
  return (
    <div
      className={clsx(
        'panel',
        interactive && 'transition-all duration-200 hover:-translate-y-0.5 hover:border-accent-400/30',
        className,
      )}
    >
      {children}
    </div>
  )
}

export function CardHeader({
  title,
  subtitle,
  action,
}: {
  title: string
  subtitle?: string
  action?: ReactNode
}) {
  return (
    <div className="flex items-start justify-between gap-4 px-6 pb-1 pt-5">
      <div>
        <h3 className="font-display text-[15px] font-semibold tracking-tight text-ink">{title}</h3>
        {subtitle && <p className="mt-0.5 text-xs text-ink3">{subtitle}</p>}
      </div>
      {action}
    </div>
  )
}

const badgeColors = {
  gray: 'bg-panel text-ink2 border-line',
  green: 'bg-emerald-400/10 text-emerald-400 border-emerald-400/25',
  red: 'bg-red-400/10 text-red-400 border-red-400/25',
  amber: 'bg-ember-400/10 text-ember-400 border-ember-400/25',
  blue: 'bg-sky-400/10 text-sky-400 border-sky-400/25',
  purple: 'bg-purple-400/10 text-purple-400 border-purple-400/25',
  volt: 'bg-accent-400/10 text-accent-300 border-accent-400/30',
}

export type BadgeColor = keyof typeof badgeColors

export function Badge({ children, color = 'gray' }: { children: ReactNode; color?: BadgeColor }) {
  return (
    <span
      className={clsx(
        'inline-flex items-center gap-1 rounded-full border px-2 py-0.5 text-[11px] font-medium',
        badgeColors[color],
      )}
    >
      {children}
    </span>
  )
}

export function Spinner({ className }: { className?: string }) {
  return (
    <div className={clsx('flex items-center justify-center py-14', className)}>
      <span className="h-7 w-7 animate-spin rounded-full border-[3px] border-accent-400 border-t-transparent opacity-80" />
    </div>
  )
}

export function PageHeader({
  title,
  subtitle,
  action,
}: {
  title: string
  subtitle?: string
  action?: ReactNode
}) {
  return (
    <div className="mb-6 flex flex-wrap items-end justify-between gap-3">
      <div>
        <h1 className="font-display text-[22px] font-bold tracking-tight text-ink">{title}</h1>
        {subtitle && <p className="mt-0.5 text-sm text-ink3">{subtitle}</p>}
      </div>
      {action}
    </div>
  )
}
