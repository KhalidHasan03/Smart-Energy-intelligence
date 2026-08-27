import { type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { tariffApi } from '@/api/energy'
import { apiErrorMessage } from '@/api/client'
import { useToast } from '@/components/ui/toastContext'
import { Card, CardHeader, Badge, Spinner, EmptyState } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Form'
import { formatCurrency, formatDate } from '@/lib/format'

export function TariffsTab({ propertyId }: { propertyId: number }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const { data: tariffs, isLoading } = useQuery({
    queryKey: ['tariffs', propertyId],
    queryFn: () => tariffApi.list(propertyId),
  })

  const mutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) => tariffApi.create(propertyId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['tariffs', propertyId] })
      queryClient.invalidateQueries({ queryKey: ['property-summary', propertyId] })
      toast.success('Tariff saved.')
    },
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    mutation.mutate({
      rate_per_kwh: Number(fd.get('rate_per_kwh')),
      service_charge: Number(fd.get('service_charge')) || 0,
      effective_from: fd.get('effective_from'),
    })
    ;(e.target as HTMLFormElement).reset()
  }

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
      <Card className="lg:col-span-2">
        <CardHeader title="Tariff history" subtitle="Newest first. The latest effective rate applies to new days." />
        {isLoading ? (
          <Spinner />
        ) : !tariffs?.length ? (
          <EmptyState
            title="No custom tariff"
            description="The platform default rate is being used. Add your utility's actual rate for accurate bills."
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                  <th className="px-5 py-3">Effective from</th>
                  <th className="px-5 py-3 text-right">Rate / kWh</th>
                  <th className="px-5 py-3 text-right">Service charge</th>
                  <th className="px-5 py-3 text-right">Currency</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {tariffs.map((t, i) => (
                  <tr key={t.id}>
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-2">
                        {formatDate(t.effective_from)}
                        {i === 0 && <Badge color="green">Latest</Badge>}
                      </div>
                    </td>
                    <td className="px-5 py-3.5 text-right font-semibold tabular-nums">
                      {formatCurrency(t.rate_per_kwh, t.currency)}
                    </td>
                    <td className="px-5 py-3.5 text-right tabular-nums">
                      {formatCurrency(t.service_charge, t.currency)}
                    </td>
                    <td className="px-5 py-3.5 text-right text-ink3">{t.currency}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      <Card>
        <CardHeader title="Add new rate" subtitle="Useful when the utility changes prices." />
        <form onSubmit={onSubmit} className="space-y-4 px-5 py-4">
          {mutation.isError && (
            <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
              {apiErrorMessage(mutation.error)}
            </div>
          )}
          <Field label="Rate per kWh">
            <Input name="rate_per_kwh" type="number" step="0.0001" min="0.0001" required placeholder="0.15" />
          </Field>
          <Field label="Monthly service charge">
            <Input name="service_charge" type="number" step="0.01" min="0" defaultValue={0} />
          </Field>
          <Field label="Effective from">
            <Input name="effective_from" type="date" required defaultValue={new Date().toISOString().slice(0, 10)} />
          </Field>
          <Button type="submit" loading={mutation.isPending} className="w-full">
            Save tariff
          </Button>
        </form>
      </Card>
    </div>
  )
}
