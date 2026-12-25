import { type FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { readingApi } from '@/api/energy'
import { apiErrorMessage } from '@/api/client'
import { useToast } from '@/components/ui/toastContext'
import { Card, CardHeader, Badge, Spinner, EmptyState } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Field, Input, Textarea } from '@/components/ui/Form'
import { formatDate } from '@/lib/format'

export function ReadingsTab({ propertyId }: { propertyId: number }) {
  const queryClient = useQueryClient()
  const toast = useToast()
  const { data: readings, isLoading } = useQuery({
    queryKey: ['readings', propertyId],
    queryFn: () => readingApi.list(propertyId),
  })

  const latest = readings?.[0] ?? null
  const suggestedValue = latest ? Number(latest.reading_value) + 10 : null

  const mutation = useMutation({
    mutationFn: (payload: Record<string, unknown>) => readingApi.create(propertyId, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['readings', propertyId] })
      queryClient.invalidateQueries({ queryKey: ['property-consumption', propertyId] })
      queryClient.invalidateQueries({ queryKey: ['property-bills', propertyId] })
      queryClient.invalidateQueries({ queryKey: ['property-summary', propertyId] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      toast.success('Reading saved - daily history updated.')
    },
  })

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const form = e.currentTarget
    const fd = new FormData(form)
    mutation.reset()
    mutation.mutate({
      reading_date: fd.get('reading_date'),
      reading_value: Number(fd.get('reading_value')),
      notes: fd.get('notes') || null,
    })
    form.reset()
  }

  return (
    <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
      <Card className="lg:col-span-2">
        <CardHeader
          title="Reading history"
          subtitle="Actual consumption between readings replaces estimates and improves accuracy."
        />
        {isLoading ? (
          <Spinner />
        ) : !readings?.length ? (
          <EmptyState
            title="No readings yet"
            description="Submit your meter value periodically to calibrate the system with real data."
          />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                  <th className="px-5 py-3">Date</th>
                  <th className="px-5 py-3 text-right">Reading</th>
                  <th className="px-5 py-3 text-right">Previous</th>
                  <th className="px-5 py-3 text-right">Consumed</th>
                  <th className="px-5 py-3">Notes</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {readings.map((r) => (
                  <tr key={r.id}>
                    <td className="px-5 py-3.5">{formatDate(r.reading_date)}</td>
                    <td className="px-5 py-3.5 text-right font-semibold tabular-nums">{r.reading_value.toLocaleString()}</td>
                    <td className="px-5 py-3.5 text-right tabular-nums text-ink3">
                      {r.previous_value?.toLocaleString() ?? '—'}
                    </td>
                    <td className="px-5 py-3.5 text-right tabular-nums">
                      {r.consumed_kwh !== null ? (
                        <Badge color="blue">{Number(r.consumed_kwh).toFixed(1)} kWh</Badge>
                      ) : (
                        <span className="text-ink3">first reading</span>
                      )}
                    </td>
                    <td className="max-w-[180px] truncate px-5 py-3.5 text-ink3">{r.notes ?? '—'}</td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      <Card>
        <CardHeader title="Submit a reading" subtitle="Cumulative meter value (kWh)." />
        <form onSubmit={onSubmit} className="space-y-4 px-5 py-4">
          <div className="rounded-xl border border-line bg-panel/40 px-3 py-2 text-xs text-ink3">
            {latest
              ? `Last recorded: ${latest.reading_value.toLocaleString()} kWh on ${formatDate(latest.reading_date)}. Enter a value at or above this number.`
              : "First reading for this property. Any non-negative cumulative meter value is accepted."}
          </div>
          {mutation.isError && (
            <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700">
              {apiErrorMessage(mutation.error)}
            </div>
          )}
          {mutation.isSuccess && (
            <div className="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-xs text-green-700">
              Reading saved - daily history updated.
            </div>
          )}
          <Field label="Reading date" hint="Today or an earlier date">
            <Input name="reading_date" type="date" required defaultValue={new Date().toISOString().slice(0, 10)} max={new Date().toISOString().slice(0, 10)} />
          </Field>
          <Field label="Meter value (kWh)" hint={latest ? `Must be ≥ ${latest.reading_value.toLocaleString()}` : "Cumulative total shown on your meter"}>
            <Input name="reading_value" type="number" step="0.01" min={latest ? latest.reading_value : 0} required placeholder={suggestedValue !== null ? `e.g. ${suggestedValue.toFixed(1)}` : "e.g. 15234.6"} />
          </Field>
          <Field label="Notes">
            <Textarea name="notes" placeholder="Optional" />
          </Field>
          <Button type="submit" loading={mutation.isPending} className="w-full">
            Save reading
          </Button>
        </form>
      </Card>
    </div>
  )
}
