import { useState, type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { adminApi } from '@/api/admin'
import type { ApplianceCategory } from '@/lib/types'
import { Card, Spinner } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Modal } from '@/components/ui/Modal'
import { Field, Input } from '@/components/ui/Form'
import { apiErrorMessage } from '@/api/client'

export default function AdminCategoriesPage() {
  const queryClient = useQueryClient()
  const [open, setOpen] = useState(false)
  const [editing, setEditing] = useState<ApplianceCategory | null>(null)

  const { data: categories, isLoading } = useQuery({
    queryKey: ['admin-categories'],
    queryFn: adminApi.categories,
  })

  const save = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      editing ? adminApi.updateCategory(editing.id, payload) : adminApi.createCategory(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['admin-categories'] })
      queryClient.invalidateQueries({ queryKey: ['categories'] })
      setOpen(false)
      setEditing(null)
    },
  })

  const deactivate = useMutation({
    mutationFn: (id: number) => adminApi.deleteCategory(id),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['admin-categories'] })
      queryClient.invalidateQueries({ queryKey: ['categories'] })
    },
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    const payload: Record<string, unknown> = {
      name: fd.get('name'),
      icon: fd.get('icon') || null,
      color: fd.get('color') || null,
      is_active: fd.get('is_active') === 'on',
    }
    if (!editing) payload.slug = String(fd.get('slug'))
    else if (fd.get('slug')) payload.slug = fd.get('slug')

    save.mutate(payload)
  }

  return (
    <div>
      <div className="mb-6 flex items-center justify-between">
        <div>
          <h1 className="text-xl font-bold text-ink">Appliance categories</h1>
          <p className="mt-0.5 text-sm text-ink3">Used to classify appliances and power charts.</p>
        </div>
        <Button size="sm" onClick={() => { setEditing(null); setOpen(true) }}>
          <Plus size={16} /> Add category
        </Button>
      </div>

      <Card>
        {isLoading ? (
          <Spinner />
        ) : (
          <div className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-4">
            {categories?.map((c) => (
              <div key={c.id} className={`rounded-lg border border-line p-4 ${c.is_active ? '' : 'opacity-50'}`}>
                <div className="flex items-center justify-between">
                  <span
                    className="inline-block h-3.5 w-3.5 rounded-full"
                    style={{ backgroundColor: c.color ?? '#94a3b8' }}
                  />
                  <span className="text-xs text-ink3">{c.appliances_count ?? 0} appliances</span>
                </div>
                <h3 className="mt-2 text-sm font-semibold">{c.name}</h3>
                <p className="text-xs text-ink3">{c.slug}</p>
                <div className="mt-3 flex gap-2">
                  <button
                    onClick={() => { setEditing(c); setOpen(true) }}
                    className="text-xs font-medium text-accent-400 hover:text-accent-300"
                  >
                    Edit
                  </button>
                  <button
                    onClick={() => deactivate.mutate(c.id)}
                    className="text-xs font-medium text-ink3 hover:text-red-600"
                  >
                    {c.is_active ? 'Deactivate' : 'Activate'}
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}
      </Card>

      {deactivate.isError && (
        <p className="mt-3 text-sm text-red-600">{apiErrorMessage(deactivate.error)}</p>
      )}

      <Modal open={open} onClose={() => setOpen(false)} title={editing ? 'Edit category' : 'Add category'}>
        <form onSubmit={onSubmit} className="space-y-4">
          {save.isError && (
            <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
              {apiErrorMessage(save.error)}
            </div>
          )}
          <Field label="Name">
            <Input name="name" defaultValue={editing?.name} required placeholder="e.g. Water Heating" />
          </Field>
          <Field label="Slug" hint="Lowercase with dashes. Used internally.">
            <Input name="slug" defaultValue={editing?.slug} pattern="[a-z0-9-]+" placeholder="water-heating" />
          </Field>
          <div className="grid grid-cols-2 gap-4">
            <Field label="Icon name">
              <Input name="icon" defaultValue={editing?.icon ?? ''} placeholder="plug" />
            </Field>
            <Field label="Color">
              <Input name="color" type="color" defaultValue={editing?.color ?? '#3b82f6'} />
            </Field>
          </div>
          <label className="flex items-center gap-2 text-sm text-ink2">
            <input type="checkbox" name="is_active" defaultChecked={editing?.is_active ?? true} />
            Active
          </label>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="secondary" onClick={() => setOpen(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={save.isPending}>
              {editing ? 'Save changes' : 'Add category'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
