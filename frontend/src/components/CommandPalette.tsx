import { useEffect, useMemo, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import { Search, Building2, LayoutDashboard, BellRing, Lightbulb, BarChart3, Users, Settings, FolderTree } from 'lucide-react'
import { clsx } from 'clsx'
import { propertyApi } from '@/api/energy'

interface Command {
  id: string
  label: string
  icon: typeof Search
  action: () => void
  keywords?: string
}

export function CommandPalette({ open, onClose }: { open: boolean; onClose: () => void }) {
  const navigate = useNavigate()
  const [query, setQuery] = useState('')
  const [properties, setProperties] = useState<{ id: number; name: string }[]>([])
  const [selected, setSelected] = useState(0)

  useEffect(() => {
    if (open) {
      propertyApi.list().then(setProperties).catch(() => {})
    }
  }, [open])

  const commands = useMemo<Command[]>(() => {
    const base: Command[] = [
      { id: 'dash', label: 'Dashboard', icon: LayoutDashboard, keywords: 'home overview', action: () => navigate('/dashboard') },
      { id: 'alerts', label: 'Alerts', icon: BellRing, keywords: 'notifications spikes', action: () => navigate('/alerts') },
      { id: 'recs', label: 'Recommendations', icon: Lightbulb, keywords: 'tips savings energy saving', action: () => navigate('/recommendations') },
      { id: 'admin-analytics', label: 'Admin · Analytics', icon: BarChart3, keywords: 'admin system stats', action: () => navigate('/admin/analytics') },
      { id: 'admin-users', label: 'Admin · Users', icon: Users, keywords: 'admin accounts manage', action: () => navigate('/admin/users') },
      { id: 'admin-categories', label: 'Admin · Categories', icon: FolderTree, keywords: 'admin appliance categories', action: () => navigate('/admin/categories') },
      { id: 'admin-settings', label: 'Admin · Settings', icon: Settings, keywords: 'admin configuration tariff thresholds', action: () => navigate('/admin/settings') },
    ]

    const propCommands: Command[] = properties.map((p) => ({
      id: `prop-${p.id}`,
      label: p.name,
      icon: Building2,
      keywords: 'property open view',
      action: () => navigate(`/properties/${p.id}`),
    }))

    return [...base, ...propCommands]
  }, [navigate, properties])

  const filtered = useMemo(() => {
    if (!query.trim()) return commands.slice(0, 9)
    const q = query.toLowerCase()
    return commands
      .filter((c) => c.label.toLowerCase().includes(q) || c.keywords?.includes(q))
      .slice(0, 9)
  }, [commands, query])

  // Reset search each time the palette opens (component remounts when closed).
  const key = String(open)

  // Clamp selection to the filtered list length without an extra render pass.
  const activeIndex = Math.min(selected, Math.max(0, filtered.length - 1))

  useEffect(() => {
    if (!open) return
    const handler = (e: KeyboardEvent) => {
      if (e.key === 'Escape') onClose()
      if (e.key === 'ArrowDown') {
        e.preventDefault()
        setSelected((s) => Math.min(s + 1, filtered.length - 1))
      }
      if (e.key === 'ArrowUp') {
        e.preventDefault()
        setSelected((s) => Math.max(s - 1, 0))
      }
      if (e.key === 'Enter' && filtered[activeIndex]) {
        filtered[activeIndex].action()
        onClose()
      }
    }
    window.addEventListener('keydown', handler)
    return () => window.removeEventListener('keydown', handler)
  }, [open, filtered, activeIndex, onClose])

  if (!open) return null

  return (
    <div className="fixed inset-0 z-[90] flex items-start justify-center pt-[15vh]">
      <motion.div
        initial={{ opacity: 0 }}
        animate={{ opacity: 1 }}
        className="absolute inset-0 bg-black/55 backdrop-blur-sm"
        onClick={onClose}
      />
      <motion.div
        initial={{ opacity: 0, y: -12, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ duration: 0.18 }}
        className="relative z-10 w-full max-w-lg overflow-hidden rounded-2xl border border-line bg-panel shadow-card-dark"
      >
        <div className="flex items-center gap-3 border-b border-line px-4 py-3">
          <Search size={16} className="text-ink3" />
          <input key={key}
            autoFocus
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Search pages and properties…"
            className="w-full bg-transparent text-sm text-ink placeholder:text-ink3 focus:outline-none"
          />
          <kbd className="rounded-md border border-line px-1.5 py-0.5 text-[10px] text-ink3">ESC</kbd>
        </div>
        <div className="max-h-80 overflow-y-auto p-2">
          {filtered.length === 0 && (
            <p className="px-4 py-8 text-center text-sm text-ink3">No matches found.</p>
          )}
          {filtered.map((cmd, i) => (
            <button
              key={cmd.id}
              onMouseEnter={() => setSelected(i)}
              onClick={() => {
                cmd.action()
                onClose()
              }}
              className={clsx(
                'flex w-full items-center gap-3 rounded-xl px-3.5 py-2.5 text-left text-sm transition',
                i === activeIndex ? 'bg-accent-400/10 text-accent-300' : 'text-ink2 hover:bg-card',
              )}
            >
              <cmd.icon size={16} />
              {cmd.label}
            </button>
          ))}
        </div>
      </motion.div>
    </div>
  )
}
