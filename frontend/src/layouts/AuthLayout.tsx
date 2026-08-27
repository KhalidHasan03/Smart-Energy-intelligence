import type { ReactNode } from 'react'
import { motion } from 'framer-motion'
import { LogoMark } from '@/components/ui/Logo'

/**
 * Centered glass-card auth layout over a deep-space aurora background.
 */
export function AuthLayout({ children }: { children: ReactNode }) {
  return (
    <div className="relative flex min-h-screen items-center justify-center overflow-hidden bg-midnight-950 p-4">
      {/* Aurora blobs */}
      <motion.div
        aria-hidden
        className="pointer-events-none absolute -top-32 -left-24 h-[420px] w-[420px] rounded-full bg-accent-500/[0.16] blur-3xl"
        animate={{ x: [0, 60, 0], y: [0, 40, 0] }}
        transition={{ duration: 18, repeat: Infinity, ease: 'easeInOut' }}
      />
      <motion.div
        aria-hidden
        className="pointer-events-none absolute -bottom-40 -right-20 h-[460px] w-[460px] rounded-full bg-indigo-500/[0.12] blur-3xl"
        animate={{ x: [0, -50, 0], y: [0, -30, 0] }}
        transition={{ duration: 22, repeat: Infinity, ease: 'easeInOut' }}
      />
      <motion.div
        aria-hidden
        className="pointer-events-none absolute top-1/3 left-1/2 h-[300px] w-[300px] -translate-x-1/2 rounded-full bg-accent-400/[0.07] blur-3xl"
        animate={{ scale: [1, 1.25, 1] }}
        transition={{ duration: 14, repeat: Infinity, ease: 'easeInOut' }}
      />
      {/* Grid texture */}
      <div className="grid-texture pointer-events-none absolute inset-0 opacity-70" />

      {/* Floating logo badge */}
      <motion.div
        initial={{ opacity: 0, y: -14 }}
        animate={{ opacity: 1, y: 0 }}
        transition={{ duration: 0.45, ease: [0.22, 1, 0.36, 1] }}
        className="absolute top-8 left-1/2 -translate-x-1/2 sm:top-10"
      >
        <span className="flex items-center gap-2.5">
          <LogoMark size={30} />
          <span className="font-display text-lg font-bold tracking-tight text-slate-100">
            Smart<span className="text-accent-400">Energy</span>
          </span>
        </span>
      </motion.div>

      {/* Glass card */}
      <motion.div
        initial={{ opacity: 0, y: 22, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ duration: 0.5, delay: 0.08, ease: [0.22, 1, 0.36, 1] }}
        className="relative z-10 mt-14 w-full max-w-md"
      >
        <div className="rounded-3xl border border-white/[0.08] bg-white/[0.04] p-7 shadow-[0_24px_70px_-20px_rgba(0,0,0,0.7)] backdrop-blur-xl sm:p-9">
          {/* top accent line */}
          <div className="absolute inset-x-10 top-0 h-px bg-gradient-to-r from-transparent via-accent-400/70 to-transparent" />
          {children}
        </div>

        <p className="mt-6 text-center text-xs text-slate-500">
          © {new Date().getFullYear()} SmartEnergy Platform — energy intelligence for homes, hostels & offices
        </p>
      </motion.div>
    </div>
  )
}
