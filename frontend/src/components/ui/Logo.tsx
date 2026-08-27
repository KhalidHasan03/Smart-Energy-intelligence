import { clsx } from 'clsx'

export function LogoMark({ size = 28, className }: { size?: number; className?: string }) {
  return (
    <svg
      width={size}
      height={size}
      viewBox="0 0 32 32"
      fill="none"
      className={className}
      aria-hidden="true"
    >
      <path
        d="M16 2l12.124 7v14L16 30 3.876 23V9z"
        className="stroke-accent-400"
        strokeWidth="2"
        fill="rgb(var(--c-card))"
      />
      <path d="M17.5 8L11 17h4l-1.5 7L20 15h-4z" className="fill-accent-400" />
    </svg>
  )
}

export function LogoWordmark({ size = 26, showTag = true }: { size?: number; showTag?: boolean }) {
  return (
    <span className="flex items-center gap-2.5">
      <LogoMark size={size} />
      <span className="leading-tight">
        <span className="font-display text-[17px] font-bold tracking-tight text-ink">
          Smart<span className="text-accent-400">Energy</span>
        </span>
        {showTag && (
          <span className="block text-[10px] font-medium uppercase tracking-[0.18em] text-ink3">
            Energy intelligence
          </span>
        )}
      </span>
    </span>
  )
}

export function GlowDot({ className }: { className?: string }) {
  return clsx('inline-block h-2 w-2 rounded-full bg-accent-400 shadow-glow-sm animate-pulse-glow', className)
}
