import { useEffect, useRef, useState } from 'react'
import { useInView } from 'framer-motion'

const prefersReducedMotion =
  typeof window !== 'undefined' && window.matchMedia('(prefers-reduced-motion: reduce)').matches

/**
 * Animated number that counts up when scrolled into view.
 * Renders decimals with fixed precision and optional suffix.
 */
export function AnimatedCounter({
  value,
  decimals = 1,
  duration = 0.9,
  prefix = '',
  suffix = '',
}: {
  value: number
  decimals?: number
  duration?: number
  prefix?: string
  suffix?: string
}) {
  const ref = useRef<HTMLSpanElement>(null)
  const inView = useInView(ref, { once: true, margin: '-20px' })
  const [display, setDisplay] = useState(() => (prefersReducedMotion ? value : 0))

  useEffect(() => {
    if (!inView || prefersReducedMotion) return

    let raf: number
    const start = performance.now()
    const tick = (now: number) => {
      const progress = Math.min(1, (now - start) / (duration * 1000))
      const eased = 1 - Math.pow(1 - progress, 3)
      setDisplay(value * eased)
      if (progress < 1) raf = requestAnimationFrame(tick)
    }
    raf = requestAnimationFrame(tick)

    return () => cancelAnimationFrame(raf)
  }, [inView, value, duration])

  return (
    <span ref={ref} style={{ fontVariantNumeric: 'tabular-nums' }}>
      {prefix}
      {display.toLocaleString(undefined, {
        minimumFractionDigits: decimals,
        maximumFractionDigits: decimals,
      })}
      {suffix}
    </span>
  )
}

/**
 * Radial gauge showing a percentage (0–100+) with accent glow.
 */
export function Gauge({
  percent,
  size = 120,
  label,
  sublabel,
}: {
  percent: number
  size?: number
  label?: string
  sublabel?: string
}) {
  const ref = useRef<HTMLDivElement>(null)
  const inView = useInView(ref, { once: true })
  const clamped = Math.min(100, Math.max(0, percent))
  const radius = size / 2 - 10
  const circumference = 2 * Math.PI * radius
  const arc = circumference * 0.75 // 270° gauge

  return (
    <div ref={ref} className="relative inline-flex flex-col items-center" style={{ width: size }}>
      <svg width={size} height={size} viewBox={`0 0 ${size} ${size}`} className="-rotate-[225deg]">
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          fill="none"
          strokeWidth={8}
          strokeLinecap="round"
          strokeDasharray={`${arc} ${circumference}`}
          className="stroke-line"
        />
        <circle
          cx={size / 2}
          cy={size / 2}
          r={radius}
          fill="none"
          strokeWidth={8}
          strokeLinecap="round"
          strokeDasharray={`${inView ? (arc * clamped) / 100 : 0} ${circumference}`}
          stroke="url(#gaugeGradient)"
          style={{ transition: 'stroke-dasharray 1s cubic-bezier(0.22,1,0.36,1)' }}
        />
        <defs>
          <linearGradient id="gaugeGradient" x1="0%" y1="0%" x2="100%" y2="100%">
            <stop offset="0%" stopColor="#a5f3fc" />
            <stop offset="60%" stopColor="#22d3ee" />
            <stop offset="100%" stopColor="#f59e0b" />
          </linearGradient>
        </defs>
      </svg>
      <div className="absolute inset-0 flex flex-col items-center justify-center text-center">
        <span className="font-display text-xl font-bold tabular-nums text-ink">{label}</span>
        {sublabel && <span className="text-[11px] text-ink3">{sublabel}</span>}
      </div>
    </div>
  )
}
