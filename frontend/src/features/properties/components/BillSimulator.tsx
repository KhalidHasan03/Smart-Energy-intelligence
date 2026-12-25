import { useEffect, useMemo, useState } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { AlertTriangle, RotateCcw, SlidersHorizontal } from 'lucide-react'
import { applianceApi, simulatorApi } from '@/api/energy'
import type { BillSimulation } from '@/lib/types'
import { Card, CardHeader, Spinner, Badge } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { formatCurrency, formatKwh } from '@/lib/format'

type Props = {
  propertyId: number
  currency?: string
  compact?: boolean
}

export function BillSimulator({ propertyId, currency = 'BDT', compact = false }: Props) {
  const { data: appliances, isLoading: appliancesLoading } = useQuery({
    queryKey: ['appliances', propertyId],
    queryFn: () => applianceApi.list(propertyId),
  })

  const active = useMemo(
    () => (appliances ?? []).filter((a) => a.is_active).sort((a, b) => b.daily_kwh - a.daily_kwh).slice(0, compact ? 3 : 5),
    [appliances, compact],
  )

  const [hours, setHours] = useState<Record<number, number>>({})
  const [baseline, setBaseline] = useState<BillSimulation | null>(null)

  useEffect(() => {
    if (!active.length) return
    setHours((prev) => {
      const next = { ...prev }
      for (const a of active) {
        if (next[a.id] === undefined) next[a.id] = Number(a.avg_hours_per_day)
      }
      return next
    })
  }, [active])

  const mutation = useMutation({
    mutationFn: (overrides: Record<string, number>) => simulatorApi.simulate(propertyId, overrides),
    onSuccess: (data) => {
      if (!baseline) setBaseline(data)
    },
  })

  const overrides = useMemo(() => {
    const out: Record<string, number> = {}
    for (const a of active) {
      if (hours[a.id] !== undefined) out[String(a.id)] = hours[a.id]
    }
    return out
  }, [active, hours])

  useEffect(() => {
    if (!active.length) return
    const t = window.setTimeout(() => {
      mutation.mutate(overrides)
    }, 300)
    return () => window.clearTimeout(t)
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, [JSON.stringify(overrides), propertyId, active.length])

  const result = mutation.data
  const baseCost = (baseline ?? result)?.baseline.projected_month_cost ?? 0
  const simCost = result?.simulated.projected_month_cost ?? baseCost
  const deltaCost = result?.delta.cost ?? 0
  const deltaKwh = result?.delta.kwh ?? 0
  const curr = result?.tariff.currency ?? currency
  const warning = result?.warnings?.[0]

  const onReset = () => {
    const next: Record<number, number> = {}
    for (const a of active) next[a.id] = Number(a.avg_hours_per_day)
    setHours(next)
  }

  if (appliancesLoading) return <Card><div className="p-6"><Spinner /></div></Card>

  if (!active.length) {
    return (
      <Card>
        <CardHeader title="What-If Bill Simulator" subtitle="Adjust appliance hours to see projected bill impact." />
        <p className="px-6 pb-5 text-sm text-ink3">Add active appliances to simulate savings.</p>
      </Card>
    )
  }

  return (
    <Card>
      <CardHeader
        title="What-If Bill Simulator"
        subtitle="Adjust daily usage hours and see live projected month-end impact."
        action={
          <Button variant="secondary" size="sm" onClick={onReset}>
            <RotateCcw size={14} /> Reset
          </Button>
        }
      />

      <div className="grid grid-cols-1 gap-6 px-6 pb-6 pt-4 lg:grid-cols-2">
        <div className="space-y-4">
          {active.map((a) => {
            const value = hours[a.id] ?? Number(a.avg_hours_per_day)
            return (
              <div key={a.id}>
                <div className="mb-1.5 flex items-center justify-between gap-3 text-sm">
                  <span className="truncate font-medium text-ink">{a.name}</span>
                  <span className="tabular-nums text-ink3">{value.toFixed(1)} h/day</span>
                </div>
                <input
                  type="range"
                  min={0}
                  max={24}
                  step={0.5}
                  value={value}
                  onChange={(e) => setHours((prev) => ({ ...prev, [a.id]: Number(e.target.value) }))}
                  className="w-full accent-cyan-400"
                  aria-label={`${a.name} hours per day`}
                />
                <div className="mt-1 flex justify-between text-[11px] text-ink3">
                  <span>{formatKwh(a.daily_kwh)} now</span>
                  <span>0-24h</span>
                </div>
              </div>
            )
          })}
          {!compact && appliances && appliances.filter((a) => a.is_active).length > 5 && (
            <p className="text-xs text-ink3">Showing top 5 appliances by daily usage.</p>
          )}
        </div>

        <div className="space-y-4">
          <div className="grid grid-cols-2 gap-3">
            <div className="rounded-xl border border-line bg-panel/40 p-4">
              <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink3">Baseline projection</p>
              <p className="mt-2 font-display text-2xl font-bold tabular-nums text-ink">{formatCurrency(baseCost, curr)}</p>
              <p className="mt-1 text-xs text-ink3">{formatKwh((baseline ?? result)?.baseline.projected_month_kwh ?? 0)} projected</p>
            </div>
            <div className="rounded-xl border border-accent-400/25 bg-accent-400/[0.06] p-4">
              <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-accent-300">Simulated projection</p>
              <p className="mt-2 font-display text-2xl font-bold tabular-nums text-ink">{formatCurrency(simCost, curr)}</p>
              <p className="mt-1 text-xs text-ink3">{formatKwh(result?.simulated.projected_month_kwh ?? 0)} projected</p>
            </div>
          </div>

          <div className="rounded-xl border border-line p-4">
            <div className="flex items-center justify-between gap-3">
              <div className="flex items-center gap-2 text-sm font-medium text-ink">
                <SlidersHorizontal size={16} className="text-accent-400" />
                Estimated impact
              </div>
              <Badge color={deltaCost < 0 ? 'green' : deltaCost > 0 ? 'amber' : 'gray'}>
                {deltaCost > 0 ? '+' : ''}{formatCurrency(deltaCost, curr)}
              </Badge>
            </div>
            <p className={`mt-2 text-sm ${deltaCost < 0 ? 'text-emerald-400' : deltaCost > 0 ? 'text-amber-400' : 'text-ink3'}`}>
              {deltaCost < 0
                ? `You could save about ${formatCurrency(Math.abs(deltaCost), curr)} this month (${formatKwh(Math.abs(deltaKwh))}).`
                : deltaCost > 0
                  ? `This increases projected cost by ${formatCurrency(deltaCost, curr)} (${formatKwh(deltaKwh)}).`
                  : 'Adjust sliders to see savings or extra cost.'}
            </p>
          </div>

          {warning && (
            <div className="flex items-start gap-3 rounded-xl border border-amber-400/30 bg-amber-400/10 px-4 py-3 text-sm text-amber-200">
              <AlertTriangle size={16} className="mt-0.5 shrink-0 text-amber-400" />
              <div>
                <p className="font-medium text-amber-300">Threshold warning</p>
                <p className="mt-0.5 text-xs text-amber-200/90">{warning.message}</p>
              </div>
            </div>
          )}

          {mutation.isPending && <p className="text-xs text-ink3">Recalculating...</p>}
        </div>
      </div>
    </Card>
  )
}
