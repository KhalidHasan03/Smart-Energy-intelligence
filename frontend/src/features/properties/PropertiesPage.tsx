import { useState } from 'react'
import { Link } from 'react-router-dom'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Building2, Plus, Pencil, Home, Hotel, Briefcase } from 'lucide-react'
import { propertyApi } from '@/api/energy'
import type { Property } from '@/lib/types'
import { Card, Badge, Spinner, EmptyState, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { PropertyFormModal } from './PropertyFormModal'
import { PROPERTY_TYPE_LABELS } from '@/lib/format'

const typeIcons = { home: Home, hostel: Hotel, office: Briefcase }

export default function PropertiesPage() {
  const queryClient = useQueryClient()
  const { data: properties, isLoading } = useQuery({ queryKey: ['properties'], queryFn: propertyApi.list })

  const [formOpen, setFormOpen] = useState(false)
  const [editing, setEditing] = useState<Property | null>(null)
  const [deleting, setDeleting] = useState<Property | null>(null)

  const remove = useMutation({
    mutationFn: (id: number) => propertyApi.remove(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['properties'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      setDeleting(null)
    },
  })

  return (
    <div>
      <PageHeader
        title="Properties"
        subtitle="Homes, hostels and offices you track."
        action={
          <Button
            size="sm"
            onClick={() => {
              setEditing(null)
              setFormOpen(true)
            }}
          >
            <Plus size={16} /> Add property
          </Button>
        }
      />

      {isLoading ? (
        <Spinner />
      ) : !properties?.length ? (
        <Card>
          <EmptyState
            icon={<Building2 size={44} />}
            title="No properties yet"
            description="Create a property to start tracking appliances and estimating your bill."
            action={
              <Button onClick={() => setFormOpen(true)}>
                <Plus size={16} /> Add your first property
              </Button>
            }
          />
        </Card>
      ) : (
        <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
          {properties.map((p) => {
            const Icon = typeIcons[p.type] ?? Building2
            return (
              <Card key={p.id} className="group relative p-5 transition hover:shadow-md">
                <Link to={`/properties/${p.id}`} className="block">
                  <div className="flex items-start justify-between">
                    <div className="flex items-center gap-3">
                      <div className="rounded-lg bg-accent-400/10 p-2.5 text-accent-400">
                        <Icon size={20} />
                      </div>
                      <div>
                        <h3 className="font-semibold text-ink">{p.name}</h3>
                        <p className="text-xs capitalize text-ink3">
                          {PROPERTY_TYPE_LABELS[p.type]}
                          {p.city ? ` · ${p.city}` : ''}
                        </p>
                      </div>
                    </div>
                    {!p.is_active && <Badge color="gray">Inactive</Badge>}
                  </div>

                  <div className="mt-4 flex gap-4 text-xs text-ink3">
                    <span>{p.appliances_count ?? 0} appliances</span>
                    {p.has_rooms && <span>{p.rooms_count ?? 0} rooms</span>}
                  </div>
                </Link>

                <div className="mt-4 flex items-center justify-between border-t border-line pt-3">
                  <span className="text-xs text-ink3">{p.currency}</span>
                  <div className="flex gap-1 opacity-0 transition group-hover:opacity-100">
                    <button
                      onClick={() => {
                        setEditing(p)
                        setFormOpen(true)
                      }}
                      className="rounded-md p-1.5 text-ink3 hover:bg-gray-100 hover:text-accent-400"
                      aria-label={`Edit ${p.name}`}
                    >
                      <Pencil size={14} />
                    </button>
                    <button
                      onClick={() => setDeleting(p)}
                      className="rounded-md p-1.5 text-ink3 hover:bg-red-50 hover:text-red-600"
                      aria-label={`Delete ${p.name}`}
                    >
                      <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" strokeWidth="2">
                        <path d="M3 6h18M8 6V4h8v2m-9 0v14a2 2 0 002 2h6a2 2 0 002-2V6" strokeLinecap="round" />
                      </svg>
                    </button>
                  </div>
                </div>
              </Card>
            )
          })}
        </div>
      )}

      <PropertyFormModal open={formOpen} onClose={() => setFormOpen(false)} property={editing} />

      {deleting && (
        <ConfirmDelete
          name={deleting.name}
          loading={remove.isPending}
          onCancel={() => setDeleting(null)}
          onConfirm={() => remove.mutate(deleting.id)}
        />
      )}
    </div>
  )
}

function ConfirmDelete({
  name,
  onConfirm,
  onCancel,
  loading,
}: {
  name: string
  onConfirm: () => void
  onCancel: () => void
  loading?: boolean
}) {
  return (
    <div className="fixed inset-0 z-50 flex items-center justify-center p-4">
      <div className="absolute inset-0 bg-black/40" onClick={onCancel} />
      <div className="relative z-10 w-full max-w-md rounded-2xl border border-line bg-card p-6 shadow-card-dark">
        <h2 className="text-base font-semibold">Delete "{name}"?</h2>
        <p className="mt-2 text-sm text-ink2">
          This permanently removes the property along with its rooms, appliances, consumption history,
          alerts and recommendations.
        </p>
        <div className="mt-5 flex justify-end gap-2">
          <Button variant="secondary" onClick={onCancel}>
            Cancel
          </Button>
          <Button variant="danger" onClick={onConfirm} loading={loading}>
            Delete
          </Button>
        </div>
      </div>
    </div>
  )
}
