import { type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { propertyApi, platformApi } from '@/api/energy'
import { apiErrorMessage } from '@/api/client'
import { useToast } from '@/components/ui/toastContext'
import type { Property } from '@/lib/types'
import { Modal } from '@/components/ui/Modal'
import { Button } from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Form'

interface Props {
  open: boolean
  onClose: () => void
  property?: Property | null
}

export function PropertyFormModal({ open, onClose, property }: Props) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const isEdit = Boolean(property)

  // Platform defaults come from the API — nothing hardcoded in the UI.
  const { data: defaults } = useQuery({
    queryKey: ['platform-defaults'],
    queryFn: platformApi.defaults,
    enabled: open,
    staleTime: Infinity,
  })

  const mutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) =>
      isEdit ? propertyApi.update(property!.id, payload) : propertyApi.create(payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['properties'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      if (isEdit) queryClient.invalidateQueries({ queryKey: ['property', property!.id] })
      toast.success(isEdit ? 'Property updated.' : 'Property created.')
      onClose()
    },
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    const payload: Record<string, unknown> = {
      name: fd.get('name'),
      type: fd.get('type'),
      address: fd.get('address') || null,
      city: fd.get('city') || null,
      currency: fd.get('currency'),
      occupants: Number(fd.get('occupants')) || 1,
    }
    const rate = fd.get('rate_per_kwh')
    if (!isEdit && rate) {
      payload.initial_tariff_rate = rate
    }

    mutation.mutate(payload)
  }

  return (
    <Modal open={open} onClose={onClose} title={isEdit ? 'Edit property' : 'Add property'}>
      <form onSubmit={onSubmit} className="space-y-4">
        {mutation.isError && (
          <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
            {apiErrorMessage(mutation.error)}
          </div>
        )}

        <Field label="Name">
          <Input name="name" defaultValue={property?.name} required placeholder="e.g. Main House" />
        </Field>

        <div className="grid grid-cols-2 gap-4">
          <Field label="Type">
            <Select name="type" defaultValue={property?.type ?? 'home'} required>
              <option value="home">Home</option>
              <option value="hostel">Hostel</option>
              <option value="office">Office</option>
            </Select>
          </Field>
          <Field label="Currency" hint="3-letter code">
            <Input
              name="currency"
              defaultValue={property?.currency ?? defaults?.currency ?? 'USD'}
              maxLength={3}
              required
            />
          </Field>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field label="City">
            <Input name="city" defaultValue={property?.city ?? ''} placeholder="Optional" />
          </Field>
          <Field label="Occupants">
            <Input name="occupants" type="number" min={1} defaultValue={property?.occupants ?? 1} />
          </Field>
        </div>

        <Field label="Address">
          <Input name="address" defaultValue={property?.address ?? ''} placeholder="Optional" />
        </Field>

        {!isEdit && (
          <Field
            label="Electricity rate per kWh"
            hint={
              defaults
                ? `Platform default: ${defaults.tariff_rate}/kWh — you can change this later in the property's tariff settings.`
                : 'You can change this later in the property\'s tariff settings.'
            }
          >
            <Input
              name="rate_per_kwh"
              type="number"
              step="0.0001"
              min="0.0001"
              defaultValue={defaults?.tariff_rate ?? ''}
            />
          </Field>
        )}

        <div className="flex justify-end gap-2 pt-2">
          <Button type="button" variant="secondary" onClick={onClose}>
            Cancel
          </Button>
          <Button type="submit" loading={mutation.isPending}>
            {isEdit ? 'Save changes' : 'Add property'}
          </Button>
        </div>
      </form>
    </Modal>
  )
}
