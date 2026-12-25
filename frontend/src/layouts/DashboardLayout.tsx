import { useEffect, useRef, useState } from 'react'
import { Link, NavLink, Outlet, useNavigate } from 'react-router-dom'
import { useQuery, useQueryClient } from '@tanstack/react-query'
import { AnimatePresence, motion } from 'framer-motion'
import {
  LayoutDashboard,
  Building2,
  BellRing,
  Lightbulb,
  Users,
  FolderTree,
  Settings,
  BarChart3,
  LogOut,
  Zap,
  Moon,
  Sun,
  Search,
  UserCircle2,
} from 'lucide-react'
import { clsx } from 'clsx'
import { useAuthStore } from '@/store/auth'
import { useTheme } from '@/lib/themeContext'
import { alertApi } from '@/api/dashboard'
import { LogoWordmark, GlowDot } from '@/components/ui/Logo'
import { Badge } from '@/components/ui/Card'
import { CommandPalette } from '@/components/CommandPalette'
import { relativeTime } from '@/lib/format'

const userNav = [
  { to: '/dashboard', label: 'Dashboard', icon: LayoutDashboard },
  { to: '/properties', label: 'Properties', icon: Building2 },
  { to: '/alerts', label: 'Alerts', icon: BellRing },
  { to: '/recommendations', label: 'Recommendations', icon: Lightbulb },
]

const adminNav = [
  { to: '/admin/analytics', label: 'Analytics', icon: BarChart3 },
  { to: '/admin/users', label: 'Users', icon: Users },
  { to: '/admin/properties', label: 'All Properties', icon: Building2 },
  { to: '/admin/categories', label: 'Categories', icon: FolderTree },
  { to: '/admin/settings', label: 'Settings', icon: Settings },
]

function AlertBell() {
  const [open, setOpen] = useState(false)
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const ref = useRef<HTMLDivElement>(null)

  const { data: alerts } = useQuery({
    queryKey: ['bell-alerts'],
    queryFn: () => alertApi.list(true),
    refetchInterval: 60_000,
  })

  useEffect(() => {
    if (!open) return
    const close = (e: MouseEvent) => {
      if (ref.current && !ref.current.contains(e.target as Node)) setOpen(false)
    }
    document.addEventListener('mousedown', close)
    return () => document.removeEventListener('mousedown', close)
  }, [open])

  const unread = alerts?.length ?? 0

  return (
    <div className="relative" ref={ref}>
      <button
        onClick={() => setOpen((o) => !o)}
        className={clsx(
          'relative rounded-xl border border-line bg-panel p-2 text-ink2 transition hover:text-ink',
          unread > 0 && 'border-accent-400/30',
        )}
        aria-label={`Alerts${unread > 0 ? ` (${unread} unread)` : ''}`}
      >
        <BellRing size={17} />
        {unread > 0 && (
          <span className="absolute -right-1 -top-1 flex h-4 min-w-4 items-center justify-center rounded-full bg-accent-400 px-1 text-[10px] font-bold text-midnight-900">
            {unread > 9 ? '9+' : unread}
          </span>
        )}
      </button>

      <AnimatePresence>
        {open && (
          <motion.div
            initial={{ opacity: 0, y: -6, scale: 0.98 }}
            animate={{ opacity: 1, y: 0, scale: 1 }}
            exit={{ opacity: 0, y: -6, scale: 0.98 }}
            transition={{ duration: 0.15 }}
            className="absolute right-0 z-50 mt-2 w-80 overflow-hidden rounded-2xl border border-line bg-panel shadow-card-dark"
          >
            <div className="flex items-center justify-between border-b border-line px-4 py-3">
              <p className="font-display text-[13px] font-semibold">Unread alerts</p>
              <div className="flex items-center gap-2">
                <GlowDot />
                <Badge color="volt">{unread}</Badge>
              </div>
            </div>
            {unread === 0 ? (
              <p className="px-4 py-8 text-center text-sm text-ink3">You're all caught up.</p>
            ) : (
              <>
                <div className="max-h-72 divide-y divide-line overflow-y-auto">
                  {alerts?.slice(0, 5).map((a) => (
                    <div key={a.id} className="px-4 py-3">
                      <p className="text-[13px] font-medium text-ink">{a.title}</p>
                      <p className="mt-0.5 line-clamp-1 text-xs text-ink3">{a.message}</p>
                      <p className="mt-1 text-[10px] text-ink3">{relativeTime(a.triggered_at)}</p>
                    </div>
                  ))}
                </div>
                <div className="border-t border-line p-2">
                  <button
                    className="w-full rounded-lg px-3 py-2 text-xs font-medium text-accent-300 hover:bg-card"
                    onClick={async () => {
                      await alertApi.markAllRead()
                      queryClient.invalidateQueries({ queryKey: ['bell-alerts'] })
                      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
                    }}
                  >
                    Mark all as read
                  </button>
                  <button
                    className="w-full rounded-lg px-3 py-2 text-xs font-medium text-ink2 hover:bg-card"
                    onClick={() => {
                      setOpen(false)
                      navigate('/alerts')
                    }}
                  >
                    View all alerts
                  </button>
                </div>
              </>
            )}
          </motion.div>
        )}
      </AnimatePresence>
    </div>
  )
}

export function DashboardLayout({ isAdminArea = false }: { isAdminArea?: boolean }) {
  const { user, logout } = useAuthStore()
  const { theme, toggle } = useTheme()
  const navigate = useNavigate()
  const queryClient = useQueryClient()
  const [mobileOpen, setMobileOpen] = useState(false)
  const [paletteOpen, setPaletteOpen] = useState(false)

  const nav = isAdminArea ? adminNav : userNav

  useEffect(() => {
    const handler = (e: KeyboardEvent) => {
      if ((e.ctrlKey || e.metaKey) && e.key.toLowerCase() === 'k') {
        e.preventDefault()
        setPaletteOpen(true)
      }
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
  }, [])

  const handleLogout = async () => {
    logout()
    queryClient.clear()
    navigate('/login')
  }

  return (
    <div className="flex min-h-screen">
      {/* Sidebar */}
      <aside
        className={clsx(
          'fixed inset-y-0 left-0 z-40 w-64 transform border-r border-line bg-panel transition-transform duration-200 lg:static lg:translate-x-0',
          mobileOpen ? 'translate-x-0' : '-translate-x-full',
        )}
      >
        <div className="flex h-16 items-center border-b border-line px-5">
          <Link to="/dashboard">
            <LogoWordmark />
          </Link>
        </div>

        <nav className="mt-4 space-y-1 px-3">
          {!isAdminArea && user?.role === 'admin' && (
            <button
              onClick={() => navigate('/admin/analytics')}
              className="mb-2 flex w-full items-center justify-between rounded-xl border border-accent-400/25 bg-accent-400/[0.07] px-3.5 py-2.5 text-left text-xs font-semibold text-accent-300 transition hover:bg-accent-400/[0.12]"
            >
              Admin panel
              <Zap size={13} />
            </button>
          )}
          {isAdminArea && (
            <button
              onClick={() => navigate('/dashboard')}
              className="mb-2 w-full rounded-xl px-3.5 py-2.5 text-left text-xs font-medium text-ink3 transition hover:bg-card hover:text-ink"
            >
              <- Back to app
            </button>
          )}

          {nav.map(({ to, label, icon: Icon }) => (
            <NavLink key={to} to={to} onClick={() => setMobileOpen(false)} className="group relative block">
              {({ isActive }) => (
                <span
                  className={clsx(
                    'relative flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-medium transition-all',
                    isActive ? 'text-accent-300' : 'text-ink2 hover:bg-card hover:text-ink',
                  )}
                >
                  {isActive && (
                    <motion.span
                      layoutId={isAdminArea ? 'admin-nav-pill' : 'user-nav-pill'}
                      className="absolute inset-0 rounded-xl border border-accent-400/25 bg-accent-400/[0.08]"
                      transition={{ type: 'spring', stiffness: 380, damping: 32 }}
                    />
                  )}
                  <Icon size={18} className="relative" />
                  <span className="relative">{label}</span>
                </span>
              )}
            </NavLink>
          ))}
        </nav>

        {/* bottom profile */}
        <div className="absolute inset-x-0 bottom-0 border-t border-line p-4">
          <button
            onClick={() => navigate('/profile')}
            className="mb-3 flex w-full items-center gap-3 rounded-xl px-2 py-2 text-left transition hover:bg-card"
          >
            <span className="flex h-9 w-9 items-center justify-center rounded-xl bg-gradient-to-br from-accent-400/25 to-accent-600/10 font-display text-sm font-bold text-accent-300">
              {user?.name.charAt(0).toUpperCase()}
            </span>
            <span className="min-w-0">
              <span className="block truncate text-sm font-medium text-ink">{user?.name}</span>
              <span className="block truncate text-xs capitalize text-ink3">{user?.role}</span>
            </span>
          </button>
          <button
            onClick={handleLogout}
            className="flex w-full items-center gap-2.5 rounded-xl px-3 py-2 text-sm text-ink3 transition hover:bg-red-500/10 hover:text-red-400"
          >
            <LogOut size={15} />
            Sign out
          </button>
        </div>
      </aside>

      {mobileOpen && (
        <div className="fixed inset-0 z-30 bg-black/50 lg:hidden" onClick={() => setMobileOpen(false)} />
      )}

      {/* Main */}
      <main className="min-w-0 flex-1">
        <header className="sticky top-0 z-20 border-b border-line bg-canvas/85 backdrop-blur-md">
          <div className="flex h-16 items-center justify-between gap-3 px-4 lg:px-8">
            <div className="flex items-center gap-3">
              <button
                onClick={() => setMobileOpen(true)}
                className="rounded-xl border border-line p-2 text-ink2 hover:text-ink lg:hidden"
                aria-label="Open menu"
              >
                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                  <path d="M3 6h18M3 12h18M3 18h18" strokeLinecap="round" />
                </svg>
              </button>
              <button
                onClick={() => setPaletteOpen(true)}
                className="hidden items-center gap-2.5 rounded-xl border border-line bg-panel px-3.5 py-2 text-xs text-ink3 transition hover:border-line/70 hover:text-ink2 sm:flex"
              >
                <Search size={14} />
                Quick search...
                <kbd className="rounded-md border border-line bg-canvas px-1.5 py-0.5 text-[10px]">Ctrl K</kbd>
              </button>
            </div>

            <div className="flex items-center gap-2.5">
              {!isAdminArea && <AlertBell />}
              <button
                onClick={toggle}
                className="rounded-xl border border-line bg-panel p-2 text-ink2 transition hover:text-ink"
                aria-label={`Switch to ${theme === 'dark' ? 'light' : 'dark'} mode`}
              >
                {theme === 'dark' ? <Sun size={16} /> : <Moon size={16} />}
              </button>
              <div className="relative hidden sm:block">
                <button
                  onClick={() => navigate('/profile')}
                  className="rounded-xl border border-line bg-panel p-1.5 text-ink2 transition hover:text-ink"
                  aria-label="Profile"
                >
                  <UserCircle2 size={18} />
                </button>
              </div>
            </div>
          </div>
        </header>

        <AnimatePresence mode="wait">
          <motion.div
            key={typeof window !== 'undefined' ? window.location.pathname : 'page'}
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            exit={{ opacity: 0 }}
            transition={{ duration: 0.22, ease: 'easeOut' }}
            className="mx-auto max-w-7xl p-4 sm:p-6 lg:p-8"
          >
            <Outlet />
          </motion.div>
        </AnimatePresence>
      </main>

      <CommandPalette open={paletteOpen} onClose={() => setPaletteOpen(false)} />
    </div>
  )
}
