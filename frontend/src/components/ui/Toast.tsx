import { useCallback, useRef, useState } from 'react'
import { AnimatePresence, motion } from 'framer-motion'
import { CheckCircle2, AlertCircle, Info, X } from 'lucide-react'
import type { ReactNode } from 'react'
import { ToastContext, type ToastKind } from './toastContext'

interface ToastItem {
  id: number
  kind: ToastKind
  message: string
}

const icons: Record<ToastKind, ReactNode> = {
  success: <CheckCircle2 size={17} className="text-accent-400" />,
  error: <AlertCircle size={17} className="text-red-400" />,
  info: <Info size={17} className="text-sky-400" />,
}

export function ToastProvider({ children }: { children: ReactNode }) {
  const [items, setItems] = useState<ToastItem[]>([])
  const nextId = useRef(1)

  const dismiss = useCallback((id: number) => {
    setItems((list) => list.filter((t) => t.id !== id))
  }, [])

  const toast = useCallback(
    (kind: ToastKind, message: string) => {
      const id = nextId.current++
      setItems((list) => [...list.slice(-3), { id, kind, message }])
      setTimeout(() => dismiss(id), 4200)
    },
    [dismiss],
  )

  const value = {
    toast,
    success: (m: string) => toast('success', m),
    error: (m: string) => toast('error', m),
    info: (m: string) => toast('info', m),
  }

  return (
    <ToastContext.Provider value={value}>
      {children}
      <div className="pointer-events-none fixed bottom-4 right-4 z-[100] flex w-full max-w-sm flex-col gap-2">
        <AnimatePresence>
          {items.map((item) => (
            <motion.div
              key={item.id}
              layout
              initial={{ opacity: 0, x: 40, scale: 0.96 }}
              animate={{ opacity: 1, x: 0, scale: 1 }}
              exit={{ opacity: 0, x: 40, scale: 0.96 }}
              transition={{ duration: 0.22, ease: 'easeOut' }}
              className="pointer-events-auto flex items-start gap-2.5 rounded-xl border border-line bg-panel/95 px-4 py-3 shadow-lg backdrop-blur"
            >
              <span className="mt-0.5 shrink-0">{icons[item.kind]}</span>
              <p className="flex-1 text-sm text-ink">{item.message}</p>
              <button
                onClick={() => dismiss(item.id)}
                className="shrink-0 rounded-md p-0.5 text-ink3 hover:text-ink"
                aria-label="Dismiss"
              >
                <X size={14} />
              </button>
            </motion.div>
          ))}
        </AnimatePresence>
      </div>
    </ToastContext.Provider>
  )
}
