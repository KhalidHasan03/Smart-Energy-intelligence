import type { ReactNode } from 'react'

export function EmptyState({
  icon,
  title,
  description,
  action,
}: {
  icon?: ReactNode
  title: string
  description?: string
  action?: ReactNode
}) {
  return (
    <div className="flex flex-col items-center justify-center px-6 py-14 text-center">
      {icon && (
        <div className="relative mb-4">
          <div className="absolute inset-0 -z-10 rounded-full bg-accent-400/10 blur-xl" />
          <div className="flex h-16 w-16 items-center justify-center rounded-2xl border border-line bg-panel text-accent-400">
            {icon}
          </div>
        </div>
      )}
      <h3 className="font-display text-[15px] font-semibold text-ink">{title}</h3>
      {description && <p className="mt-1.5 max-w-sm text-sm leading-relaxed text-ink3">{description}</p>}
      {action && <div className="mt-5">{action}</div>}
    </div>
  )
}
