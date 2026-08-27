import { type FormEvent, useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Plus } from 'lucide-react'
import { roomApi } from '@/api/energy'
import { Card, Spinner, EmptyState } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Modal } from '@/components/ui/Modal'
import { Field, Input, Select } from '@/components/ui/Form'

const ROOM_TYPES = ['bedroom', 'living_room', 'kitchen', 'bathroom', 'office', 'storage', 'common_area', 'other']

export function RoomsTab({ propertyId }: { propertyId: number }) {
  const queryClient = useQueryClient()
  const [open, setOpen] = useState(false)
  const [editingId, setEditingId] = useState<number | null>(null)

  const { data: rooms, isLoading } = useQuery({ queryKey: ['rooms', propertyId], queryFn: () => roomApi.list(propertyId) })

  const create = useMutation({
    mutationFn: (payload: Record<string, unknown>) => roomApi.create(propertyId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['rooms', propertyId] })
      setOpen(false)
    },
  })

  const update = useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: Record<string, unknown> }) =>
      roomApi.update(propertyId, id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['rooms', propertyId] })
      setOpen(false)
      setEditingId(null)
    },
  })

  const remove = useMutation({
    mutationFn: (id: number) => roomApi.remove(propertyId, id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['rooms', propertyId] }),
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    const payload = {
      name: fd.get('name'),
      room_type: fd.get('room_type') || null,
      floor: Number(fd.get('floor')) || 0,
    }
    if (editingId !== null) {
      update.mutate({ id: editingId, payload })
    } else {
      create.mutate(payload)
    }
  }

  return (
    <div>
      <div className="mb-4 flex justify-end">
        <Button size="sm" onClick={() => { setEditingId(null); setOpen(true) }}>
          <Plus size={16} /> Add room
        </Button>
      </div>

      <Card>
        {isLoading ? (
          <Spinner />
        ) : !rooms?.length ? (
          <EmptyState
            title="No rooms"
            description="Useful for hostels and offices — organize appliances by room."
            action={<Button onClick={() => setOpen(true)}><Plus size={16} /> Add first room</Button>}
          />
        ) : (
          <div className="grid grid-cols-1 gap-3 p-4 sm:grid-cols-2 lg:grid-cols-3">
            {rooms.map((room) => (
              <div key={room.id} className="rounded-lg border border-line p-4">
                <div className="flex items-start justify-between">
                  <div>
                    <h3 className="text-sm font-semibold text-ink">{room.name}</h3>
                    <p className="mt-0.5 text-xs capitalize text-ink3">
                      {(room.room_type ?? 'room').replace('_', ' ')}
                      {room.floor !== 0 && ` · floor ${room.floor}`}
                    </p>
                  </div>
                  <span className="text-xs text-ink3">{room.appliances_count ?? 0} appliances</span>
                </div>
                <div className="mt-3 flex gap-2">
                  <button
                    onClick={() => { setEditingId(room.id); setOpen(true) }}
                    className="text-xs font-medium text-accent-400 hover:text-accent-300"
                  >
                    Edit
                  </button>
                  <button
                    onClick={() => remove.mutate(room.id)}
                    className="text-xs font-medium text-ink3 hover:text-red-600"
                  >
                    Delete
                  </button>
                </div>
              </div>
            ))}
          </div>
        )}
      </Card>

      <Modal open={open} onClose={() => setOpen(false)} title={editingId ? 'Edit room' : 'Add room'}>
        <form onSubmit={onSubmit} className="space-y-4">
          <Field label="Name">
            <Input name="name" required placeholder="e.g. Room 101" defaultValue={rooms?.find((r) => r.id === editingId)?.name} />
          </Field>
          <div className="grid grid-cols-2 gap-4">
            <Field label="Type">
              <Select name="room_type" defaultValue={rooms?.find((r) => r.id === editingId)?.room_type ?? ''}>
                <option value="">Select…</option>
                {ROOM_TYPES.map((t) => (
                  <option key={t} value={t}>
                    {t.replace('_', ' ')}
                  </option>
                ))}
              </Select>
            </Field>
            <Field label="Floor">
              <Input name="floor" type="number" defaultValue={rooms?.find((r) => r.id === editingId)?.floor ?? 0} />
            </Field>
          </div>
          <div className="flex justify-end gap-2 pt-2">
            <Button type="button" variant="secondary" onClick={() => setOpen(false)}>
              Cancel
            </Button>
            <Button type="submit" loading={create.isPending || update.isPending}>
              {editingId ? 'Save changes' : 'Add room'}
            </Button>
          </div>
        </form>
      </Modal>
    </div>
  )
}
