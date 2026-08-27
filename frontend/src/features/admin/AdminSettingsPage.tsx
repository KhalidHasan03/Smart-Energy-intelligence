import type { FormEvent } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { adminApi } from '@/api/admin'
import { Card, CardHeader, Spinner } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Form'
import { apiErrorMessage } from '@/api/client'

const LABELS: Record<string, string> = {
  default_tariff_rate: 'Default tariff rate per kWh',
  default_service_charge: 'Default service charge',
  high_consumption_threshold_percent: 'High-consumption alert threshold (%)',
  unusual_usage_spike_percent: 'Unusual-usage spike threshold (%)',
  unusual_usage_min_baseline_kwh: 'Minimum baseline for spike alerts (kWh)',
  alert_dedup_days: 'Alert deduplication window (days)',
  recommendation_dedup_days: 'Recommendation dedup window (days)',
}

const NUMERIC_KEYS = new Set(Object.keys(LABELS))

export default function AdminSettingsPage() {
  const queryClient = useQueryClient()

  const { data, isLoading } = useQuery({ queryKey: ['admin-settings'], queryFn: adminApi.settings })

  const save = useMutation({
    mutationFn: (settings: Record<string, unknown>) => adminApi.updateSettings(settings),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-settings'] }),
  })

  if (isLoading || !data) return <Spinner />

  const onSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)

    const settings = Object.fromEntries(
      data.editable_keys
        .filter((key) => fd.get(key) !== null && String(fd.get(key)).trim() !== '')
        .map((key) => {
          const raw = String(fd.get(key))
          return [key, NUMERIC_KEYS.has(key) && !Number.isNaN(Number(raw)) ? Number(raw) : raw]
        }),
    )

    save.mutate(settings)
  }

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-xl font-bold text-ink">Platform settings</h1>
        <p className="mt-0.5 text-sm text-ink3">
          Global defaults for billing and alerting thresholds.
        </p>
      </div>

      <div className="max-w-xl">
        <Card>
          <CardHeader title="Configuration" />
          <form key={JSON.stringify(data.settings)} className="space-y-4 px-5 py-4" onSubmit={onSubmit}>
            {save.isSuccess && (
              <div className="rounded-lg border border-green-200 bg-green-50 px-3 py-2 text-sm text-green-700">
                Settings saved.
              </div>
            )}
            {save.isError && (
              <div className="rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-sm text-red-700">
                {apiErrorMessage(save.error)}
              </div>
            )}

            {data.editable_keys.map((key) => (
              <Field key={key} label={LABELS[key] ?? key}>
                <Input
                  name={key}
                  defaultValue={String(data.settings[key] ?? '')}
                  type={NUMERIC_KEYS.has(key) ? 'number' : 'text'}
                  step="any"
                />
              </Field>
            ))}

            <Button type="submit" loading={save.isPending}>
              Save settings
            </Button>
          </form>
        </Card>
      </div>
    </div>
  )
}
