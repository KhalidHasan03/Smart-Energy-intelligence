import { clsx } from 'clsx'

export function Skeleton({ className }: { className?: string }) {
  return (
    <div
      className={clsx(
        'animate-shimmer rounded-xl bg-[linear-gradient(90deg,rgb(var(--c-line)/0.25)_0px,rgb(var(--c-line)/0.6)_80px,rgb(var(--c-line)/0.25)_160px)]',
        '[background-size:400px_100%]',
        className,
      )}
    />
  )
}

/** Layout-matched skeleton for the dashboard. */
export function DashboardSkeleton() {
  return (
    <div className="space-y-6">
      <div className="panel p-6">
        <Skeleton className="h-24 w-full" />
      </div>
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        {[...Array(4)].map((_, i) => (
          <Skeleton key={i} className="h-28" />
        ))}
      </div>
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Skeleton className="h-80 lg:col-span-2" />
        <Skeleton className="h-80" />
      </div>
    </div>
  )
}

/** Generic card-grid skeleton. */
export function CardsSkeleton({ count = 3 }: { count?: number }) {
  return (
    <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
      {[...Array(count)].map((_, i) => (
        <Skeleton key={i} className="h-44" />
      ))}
    </div>
  )
}
