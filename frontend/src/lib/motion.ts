import type { Variants } from 'framer-motion'

export const fadeUp: Variants = {
  hidden: { opacity: 0, y: 14 },
  show: {
    opacity: 1,
    y: 0,
    transition: { duration: 0.3, ease: [0.22, 1, 0.36, 1] },
  },
}

export const staggerContainer: Variants = {
  hidden: {},
  show: { transition: { staggerChildren: 0.06 } },
}

/** Page-level entrance wrapper props to spread on a motion.div. */
export const pageMotion = {
  initial: { opacity: 0, y: 10 },
  animate: { opacity: 1, y: 0 },
  transition: { duration: 0.28, ease: [0.22, 1, 0.36, 1] as const },
}

/** Chart color tokens per theme. */
export function chartTheme(dark: boolean) {
  return dark
    ? {
        grid: '#1c2942',
        axis: '#5a6780',
        tooltipBg: 'rgba(13,21,38,0.95)',
        tooltipBorder: '#22304c',
        text: '#94a3b8',
        metered: '#22d3ee',
        estimated: '#f59e0b',
        mixed: '#a78bfa',
        savings: '#34d399',
        warning: '#f59e0b',
        alert: '#fb7185',
      }
    : {
        grid: '#e8ecf3',
        axis: '#94a3b8',
        tooltipBg: 'rgba(255,255,255,0.97)',
        tooltipBorder: '#e2e8f0',
        text: '#475569',
        metered: '#0891b2',
        estimated: '#d97706',
        mixed: '#7c3aed',
        savings: '#059669',
        warning: '#d97706',
        alert: '#e11d48',
      }
}
