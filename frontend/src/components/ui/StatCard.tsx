import type { ReactNode } from 'react'
import { clsx } from 'clsx'
import { AnimatedCounter } from './DataViz'

export function StatCard({
  label,
  value,
  sub,
  icon,
  tone = 'default',
  animated = false,
  decimals = 1,
  suffix = '',
}: {
  label: string
  value: ReactNode
  sub?: ReactNode
  icon?: ReactNode
  tone?: 'default' | 'success' | 'warning' | 'danger'
  animated?: boolean
  decimals?: number
  suffix?: string
}) {
  const tones = {
    default: 'border-accent-400/20 bg-accent-400/10 text-accent-300',
    success: 'border-emerald-400/20 bg-emerald-400/10 text-emerald-400',
    warning: 'border-ember-400/25 bg-ember-400/10 text-ember-400',
    danger: 'border-red-400/25 bg-red-400/10 text-red-400',
  }

  return (
    <div className="panel group relative overflow-hidden p-5 transition-all duration-200 hover:-translate-y-0.5 hover:border-line/80">
      {/* corner glow accent */}
      <div className="pointer-events-none absolute -right-8 -top-8 h-24 w-24 rounded-full bg-accent-400/[0.06] blur-2xl transition-opacity group-hover:bg-accent-400/[0.12]" />
      <div className="flex items-start justify-between gap-3">
        <div className="min-w-0">
          <p className="truncate text-[11px] font-semibold uppercase tracking-[0.12em] text-ink3">{label}</p>
          <p className="mt-2 truncate font-display text-[26px] font-bold leading-none tracking-tight text-ink">
            {animated && typeof value === 'number' ? (
              <AnimatedCounter value={value} decimals={decimals} suffix={suffix} />
            ) : (
              value
            )}
          </p>
          {sub && <p className="mt-2 text-xs text-ink3">{sub}</p>}
        </div>
        {icon && (
          <div className={clsx('rounded-xl border p-2.5', tones[tone])}>{icon}</div>
        )}
      </div>
    </div>
  )
}
