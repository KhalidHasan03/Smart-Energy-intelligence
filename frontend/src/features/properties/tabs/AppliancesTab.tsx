import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus, Pencil, Power, LayoutGrid, List, Trash2 } from 'lucide-react'
import { clsx } from 'clsx'
import { motion, AnimatePresence } from 'framer-motion'
import { applianceApi, categoryApi, roomApi } from '@/api/energy'
import { apiErrorMessage } from '@/api/client'
import type { Appliance, Property } from '@/lib/types'
import { Card, Badge, Spinner, EmptyState } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Modal } from '@/components/ui/Modal'
import { Field, Input, Select } from '@/components/ui/Form'
import { useToast } from '@/components/ui/toastContext'
import { formatKwh } from '@/lib/format'

type ViewMode = 'grid' | 'table'

export function AppliancesTab({ property }: { property: Property }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const [view, setView] = useState<ViewMode>('grid')
  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Appliance | null>(null)

  const { data: appliances, isLoading } = useQuery({
    queryKey: ['appliances', property.id],
    queryFn: () => applianceApi.list(property.id),
  })

  const toggle = useMutation({
    mutationFn: (id: number) => applianceApi.toggle(property.id, id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['appliances', property.id] }),
  })

  const remove = useMutation({
    mutationFn: (id: number) => applianceApi.remove(property.id, id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['appliances', property.id] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['property-summary', property.id] })
      toast.success('Appliance removed.')
    },
  })

  const totalDaily = appliances?.reduce((sum, a) => sum + (a.is_active ? a.daily_kwh : 0), 0) ?? 0

  return (
    <div>
      <div className="mb-4 flex flex-wrap items-center justify-between gap-3">
        <p className="text-sm text-ink3">
          Total estimated usage:{' '}
          <span className="font-display font-semibold tabular-nums text-accent-300">{formatKwh(totalDaily)}/day</span>
        </p>
        <div className="flex items-center gap-2">
          {/* view toggle */}
          <div className="flex rounded-xl border border-line bg-panel p-1">
            {(['grid', 'table'] as ViewMode[]).map((mode) => (
              <button
                key={mode}
                onClick={() => setView(mode)}
                aria-label={`${mode} view`}
                className={clsx(
                  'rounded-lg px-2.5 py-1.5 transition',
                  view === mode ? 'bg-accent-400/15 text-accent-300' : 'text-ink3 hover:text-ink',
                )}
              >
                {mode === 'grid' ? <LayoutGrid size={15} /> : <List size={15} />}
              </button>
            ))}
          </div>
          <Button
            size="sm"
            onClick={() => {
              setEditing(null)
              setFormOpen(true)
            }}
          >
            <Plus size={16} /> Add appliance
          </Button>
        </div>
      </div>

      {isLoading ? (
        <Spinner />
      ) : !appliances?.length ? (
        <Card>
          <EmptyState
            title="No appliances yet"
            description="Add appliances with their wattage and daily usage to compute consumption automatically."
            action={
              <Button onClick={() => setFormOpen(true)}>
                <Plus size={16} /> Add first appliance
              </Button>
            }
          />
        </Card>
      ) : view === 'grid' ? (
        <AnimatePresence mode="popLayout">
          <motion.div layout className="grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-3">
            {appliances.map((a) => (
              <motion.div
                key={a.id}
                layout
                initial={{ opacity: 0, scale: 0.97 }}
                animate={{ opacity: 1, scale: 1 }}
                transition={{ duration: 0.18 }}
              >
                <Card interactive className={clsx('relative overflow-hidden p-5', !a.is_active && 'opacity-50')}>
                  {/* category rail */}
                  <span
                    className="absolute inset-y-0 left-0 w-1"
                    style={{ backgroundColor: a.category?.color ?? '#475569' }}
                  />
                  <div className="flex items-start justify-between gap-3 pl-2">
                    <div className="min-w-0">
                      <h3 className="truncate font-display text-sm font-semibold text-ink">{a.name}</h3>
                      <p className="mt-0.5 truncate text-xs text-ink3">
                        {a.category?.name}
                        {a.room ? ` · ${a.room.name}` : ''}
                      </p>
                    </div>
                    {!a.is_active && <Badge color="gray">Off</Badge>}
                  </div>

                  <div className="mt-4 flex items-end justify-between pl-2">
                    <div>
                      <p className="font-display text-xl font-bold tabular-nums text-accent-300">
                        {a.daily_kwh.toFixed(1)}
                        <span className="ml-1 text-xs font-medium text-ink3">kWh/day</span>
                      </p>
                      <p className="mt-1 text-xs tabular-nums text-ink3">
                        {a.wattage}W × {a.quantity} · {a.avg_hours_per_day}h/day
                      </p>
                    </div>
                    <div className="flex gap-1">
                      <button
                        onClick={() => toggle.mutate(a.id)}
                        title={a.is_active ? 'Deactivate' : 'Activate'}
                        className={clsx(
                          'rounded-lg border border-line p-2 transition',
                          a.is_active
                            ? 'text-accent-300 hover:bg-accent-400/10'
                            : 'text-ink3 hover:bg-card hover:text-ink',
                        )}
                      >
                        <Power size={14} />
                      </button>
                      <button
                        onClick={() => {
                          setEditing(a)
                          setFormOpen(true)
                        }}
                        title="Edit"
                        className="rounded-lg border border-line p-2 text-ink3 transition hover:bg-card hover:text-ink"
                      >
                        <Pencil size={14} />
                      </button>
                      <button
                        onClick={() => remove.mutate(a.id)}
                        title="Delete"
                        className="rounded-lg border border-line p-2 text-ink3 transition hover:bg-red-500/10 hover:text-red-400"
                      >
                        <Trash2 size={14} />
                      </button>
                    </div>
                  </div>

                  {/* usage bar */}
                  <div className="mt-4 h-1 overflow-hidden rounded-full bg-line pl-0">
                    <div
                      className="h-full rounded-full bg-gradient-to-r from-accent-500 to-accent-300"
                      style={{
                        width: `${Math.min(100, totalDaily > 0 ? ((a.is_active ? a.daily_kwh : 0) / totalDaily) * 100 : 0)}%`,
                      }}
                    />
                  </div>
                </Card>
              </motion.div>
            ))}
          </motion.div>
        </AnimatePresence>
      ) : (
        <Card>
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-line text-left text-[11px] uppercase tracking-wider text-ink3">
                  <th className="px-6 py-3.5">Appliance</th>
                  <th className="px-6 py-3.5">Category</th>
                  <th className="px-6 py-3.5 text-right">Wattage</th>
                  <th className="px-6 py-3.5 text-right">Qty</th>
                  <th className="px-6 py-3.5 text-right">Hours/day</th>
                  <th className="px-6 py-3.5 text-right">kWh/day</th>
                  <th className="px-6 py-3.5 text-right">Actions</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {appliances.map((a) => (
                  <tr key={a.id} className={clsx('transition hover:bg-panel/60', !a.is_active && 'opacity-50')}>
                    <td className="px-6 py-3.5">
                      <p className="font-medium text-ink">{a.name}</p>
                      {a.room && <p className="text-xs text-ink3">{a.room.name}</p>}
                    </td>
                    <td className="px-6 py-3.5">
                      <Badge color="blue">{a.category?.name ?? '—'}</Badge>
                    </td>
                    <td className="px-6 py-3.5 text-right tabular-nums text-ink2">{a.wattage} W</td>
                    <td className="px-6 py-3.5 text-right tabular-nums text-ink2">{a.quantity}</td>
                    <td className="px-6 py-3.5 text-right tabular-nums text-ink2">{a.avg_hours_per_day}</td>
                    <td className="px-6 py-3.5 text-right font-semibold tabular-nums text-accent-300">
                      {a.daily_kwh.toFixed(2)}
                    </td>
                    <td className="px-6 py-3.5">
                      <div className="flex justify-end gap-1">
                        <button
                          onClick={() => toggle.mutate(a.id)}
                          title={a.is_active ? 'Deactivate' : 'Activate'}
                          className="rounded-lg p-1.5 text-ink3 hover:bg-accent-400/10 hover:text-accent-300"
                        >
                          <Power size={15} />
                        </button>
                        <button
                          onClick={() => {
                            setEditing(a)
                            setFormOpen(true)
                          }}
                          title="Edit"
                          className="rounded-lg p-1.5 text-ink3 hover:bg-card hover:text-ink"
                        >
                          <Pencil size={15} />
                        </button>
                        <button
                          onClick={() => remove.mutate(a.id)}
                          title="Delete"
                          className="rounded-lg p-1.5 text-ink3 hover:bg-red-500/10 hover:text-red-400"
                        >
                          <Trash2 size={15} />
                        </button>
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        </Card>
      )}

      <ApplianceFormModal
        open={formOpen}
        onClose={() => setFormOpen(false)}
        property={property}
        appliance={editing}
      />
    </div>
  )
}

function ApplianceFormModal({
  open,
  onClose,
  property,
  appliance,
}: {
  open: boolean
  onClose: () => void
  property: Property
  appliance: Appliance | null
}) {
  const queryClient = useQueryClient()
  const isEdit = Boolean(appliance)

  const { data: categories } = useQuery({ queryKey: ['categories'], queryFn: categoryApi.list })
  const { data: rooms } = useQuery({ queryKey: ['rooms', property.id], queryFn: () => roomApi.list(property.id) })

  const mutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      isEdit
        ? applianceApi.update(property.id, appliance!.id, payload)
        : applianceApi.create(property.id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['appliances', property.id] })
      queryClient.invalidateQueries({ queryKey: ['property-summary', property.id] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      onClose()
    },
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    const roomId = fd.get('room_id')

    mutation.mutate({
      appliance_category_id: Number(fd.get('appliance_category_id')),
      room_id: roomId ? Number(roomId) : null,
      name: fd.get('name'),
      brand: fd.get('brand') || null,
      wattage: Number(fd.get('wattage')),
      quantity: Number(fd.get('quantity')),
      avg_hours_per_day: Number(fd.get('avg_hours_per_day')),
      purchase_year: fd.get('purchase_year') ? Number(fd.get('purchase_year')) : null,
      star_rating: fd.get('star_rating') ? Number(fd.get('star_rating')) : null,
    })
  }

  return (
    <Modal open={open} onClose={onClose} title={isEdit ? 'Edit appliance' : 'Add appliance'} size="lg">
      <form onSubmit={onSubmit} className="space-y-4">
        {mutation.isError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {apiErrorMessage(mutation.error)}
          </div>
        )}

        <div className="grid grid-cols-2 gap-4">
          <Field label="Name">
            <Input name="name" defaultValue={appliance?.name} required placeholder="e.g. Air Conditioner" />
          </Field>
          <Field label="Category">
            <Select name="appliance_category_id" defaultValue={appliance?.appliance_category_id ?? ''} required>
              <option value="" disabled>
                Select category
              </option>
              {categories?.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </Select>
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Room" hint={property.has_rooms ? undefined : 'Enable rooms below to organize by location'}>
            <Select name="room_id" defaultValue={appliance?.room_id ?? ''}>
              <option value="">No specific room</option>
              {rooms?.map((r) => (
                <option key={r.id} value={r.id}>
                  {r.name}
                </option>
              ))}
            </Select>
          </Field>
          <Field label="Brand / model">
            <Input name="brand" defaultValue={appliance?.brand ?? ''} placeholder="Optional" />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4 sm:grid-cols-4">
          <Field label="Wattage (W)">
            <Input name="wattage" type="number" step="0.5" min="0.5" defaultValue={appliance?.wattage} required />
          </Field>
          <Field label="Quantity">
            <Input name="quantity" type="number" min="1" defaultValue={appliance?.quantity ?? 1} required />
          </Field>
          <Field label="Hours / day">
            <Input
              name="avg_hours_per_day"
              type="number"
              step="0.5"
              min="0"
              max="24"
              defaultValue={appliance?.avg_hours_per_day}
              required
            />
          </Field>
          <Field label="Purchase year">
            <Input name="purchase_year" type="number" min="1950" max={new Date().getFullYear()} defaultValue={appliance?.purchase_year ?? ''} />
          </Field>
        </div>

        <Field label="Star rating (efficiency)" hint="1–5, if known. Used for upgrade suggestions.">
          <Select name="star_rating" defaultValue={appliance?.star_rating ?? ''}>
            <option value="">Unknown</option>
            {[1, 2, 3, 4, 5].map((n) => (
              <option key={n} value={n}>
                {n} star{n > 1 ? 's' : ''}
              </option>
            ))}
          </Select>
        </Field>

        <div className="flex justify-end gap-2 pt-2">
          <Button type="button" variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEdit ? 'Save changes' : 'Add appliance'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}
