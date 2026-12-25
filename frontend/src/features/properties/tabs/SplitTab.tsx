import { useMemo, useState } from 'react'
import { useMutation, useQuery } from '@tanstack/react-query'
import { Download, Printer, Users } from 'lucide-react'
import { PieChart, Pie, Cell, ResponsiveContainer, Tooltip } from 'recharts'
import { applianceApi, billSplitApi, roomApi } from '@/api/energy'
import { Card, CardHeader, Spinner, EmptyState, Badge } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Field, Input, Select } from '@/components/ui/Form'
import { formatCurrency, formatKwh } from '@/lib/format'

const COLORS = ['#22d3ee', '#34d399', '#f59e0b', '#fb7185', '#a78bfa', '#60a5fa']

export function SplitTab({ propertyId }: { propertyId: number }) {
  const [period, setPeriod] = useState<'current_month' | 'projected'>('current_month')
  const [mode, setMode] = useState<'by_usage' | 'equal_people'>('by_usage')
  const [peopleCount, setPeopleCount] = useState(4)
  const [roomPeople, setRoomPeople] = useState<Record<string, number>>({})

  const { data: rooms } = useQuery({ queryKey: ['rooms', propertyId], queryFn: () => roomApi.list(propertyId) })
  const { data: appliances } = useQuery({ queryKey: ['appliances', propertyId], queryFn: () => applianceApi.list(propertyId) })

  const payload = useMemo(() => ({
    period,
    mode,
    people_count: peopleCount,
    room_people: Object.fromEntries(Object.entries(roomPeople).filter(([, v]) => Number(v) > 0)),
  }), [period, mode, peopleCount, roomPeople])

  const split = useQuery({
    queryKey: ['bill-split', propertyId, payload],
    queryFn: () => billSplitApi.split(propertyId, payload),
  })

  const exportCsv = useMutation({
    mutationFn: () => billSplitApi.exportCsv(propertyId, { period, mode, people_count: peopleCount }),
  })

  const result = split.data
  const hasData = (appliances?.length ?? 0) > 0

  if (split.isLoading) return <Spinner />

  if (!hasData) {
    return (
      <Card>
        <EmptyState
          title="No appliances to split yet"
          description="Add rooms and appliances first, then this page will estimate a fair roommate/room share."
        />
      </Card>
    )
  }

  return (
    <div className="space-y-6">
      <Card className="print:border-none print:shadow-none">
        <CardHeader
          title="Fair-Share Bill Split"
          subtitle="Room-wise usage attribution with a per-person estimate."
          action={
            <div className="flex gap-2 print:hidden">
              <Button variant="secondary" size="sm" onClick={() => window.print()}>
                <Printer size={14} /> Print
              </Button>
              <Button variant="secondary" size="sm" loading={exportCsv.isPending} onClick={() => exportCsv.mutate()}>
                <Download size={14} /> Export CSV
              </Button>
            </div>
          }
        />
        <div className="grid grid-cols-1 gap-4 px-6 pb-5 pt-4 md:grid-cols-4 print:grid-cols-4">
          <Field label="Period">
            <Select value={period} onChange={(e) => setPeriod(e.target.value as 'current_month' | 'projected')}>
              <option value="current_month">Current month (to date)</option>
              <option value="projected">Projected month-end</option>
            </Select>
          </Field>
          <Field label="Split mode">
            <Select value={mode} onChange={(e) => setMode(e.target.value as 'by_usage' | 'equal_people')}>
              <option value="by_usage">By room usage</option>
              <option value="equal_people">Equal per person</option>
            </Select>
          </Field>
          <Field label="People count">
            <Input type="number" min={1} max={100} value={peopleCount} onChange={(e) => setPeopleCount(Math.max(1, Number(e.target.value) || 1))} />
          </Field>
          <div className="rounded-xl border border-line bg-panel/40 p-4">
            <p className="text-[11px] font-semibold uppercase tracking-[0.12em] text-ink3">Per person</p>
            <p className="mt-2 font-display text-2xl font-bold text-ink">{formatCurrency(result?.totals.cost_per_person ?? 0, result?.currency)}</p>
            <p className="mt-1 text-xs text-ink3">{result?.totals.people_count ?? peopleCount} people · {result?.period_label ?? ''}</p>
          </div>
        </div>

        {rooms && rooms.length > 0 && mode === 'by_usage' && (
          <div className="border-t border-line px-6 py-4 print:hidden">
            <p className="mb-3 text-xs font-semibold uppercase tracking-[0.12em] text-ink3">Optional: people per room</p>
            <div className="grid grid-cols-2 gap-3 md:grid-cols-4">
              {rooms.map((r) => (
                <Field key={r.id} label={r.name}>
                  <Input
                    type="number"
                    min={1}
                    max={50}
                    placeholder="Auto"
                    value={roomPeople[String(r.id)] ?? ''}
                    onChange={(e) => setRoomPeople((prev) => ({ ...prev, [String(r.id)]: Number(e.target.value) }))}
                  />
                </Field>
              ))}
            </div>
          </div>
        )}
      </Card>

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Room share breakdown" subtitle={result?.period_label} />
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                  <th className="px-5 py-3">Room</th>
                  <th className="px-5 py-3 text-right">kWh</th>
                  <th className="px-5 py-3 text-right">Cost</th>
                  <th className="px-5 py-3 text-right">Share</th>
                  <th className="px-5 py-3 text-right">People</th>
                  <th className="px-5 py-3 text-right">Per person</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {(result?.rooms ?? []).map((row, idx) => (
                  <tr key={`${row.room_name}-${idx}`}>
                    <td className="px-5 py-3.5">
                      <div className="flex items-center gap-2">
                        <span className="h-2.5 w-2.5 rounded-full" style={{ backgroundColor: COLORS[idx % COLORS.length] }} />
                        <span className="font-medium text-ink">{row.room_name}</span>
                        <span className="text-xs text-ink3">({row.appliance_count} appliances)</span>
                      </div>
                    </td>
                    <td className="px-5 py-3.5 text-right tabular-nums">{formatKwh(row.kwh)}</td>
                    <td className="px-5 py-3.5 text-right tabular-nums">{formatCurrency(row.cost, result?.currency)}</td>
                    <td className="px-5 py-3.5 text-right tabular-nums">{row.share_percent.toFixed(1)}%</td>
                    <td className="px-5 py-3.5 text-right tabular-nums">{row.people_count}</td>
                    <td className="px-5 py-3.5 text-right font-semibold tabular-nums text-accent-300">{formatCurrency(row.share_per_person, result?.currency)}</td>
                  </tr>
                ))}
              </tbody>
              <tfoot>
                <tr className="border-t border-line bg-panel/30">
                  <td className="px-5 py-3.5 font-semibold text-ink">Total</td>
                  <td className="px-5 py-3.5 text-right font-semibold tabular-nums">{formatKwh(result?.totals.kwh ?? 0)}</td>
                  <td className="px-5 py-3.5 text-right font-semibold tabular-nums">{formatCurrency(result?.totals.cost ?? 0, result?.currency)}</td>
                  <td className="px-5 py-3.5 text-right font-semibold tabular-nums">100%</td>
                  <td className="px-5 py-3.5 text-right font-semibold tabular-nums">{result?.totals.people_count ?? 0}</td>
                  <td className="px-5 py-3.5 text-right font-semibold tabular-nums text-accent-300">{formatCurrency(result?.totals.cost_per_person ?? 0, result?.currency)}</td>
                </tr>
              </tfoot>
            </table>
          </div>
          {result?.reconciliation.balanced && (
            <div className="px-6 pb-4">
              <Badge color="green">Balanced: room shares sum to total bill</Badge>
            </div>
          )}
        </Card>

        <Card>
          <CardHeader title="Usage share" subtitle="By room/appliance group" />
          <div className="h-72 px-4 pb-4">
            {result?.rooms?.length ? (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie data={result.rooms} dataKey="cost" nameKey="room_name" innerRadius={60} outerRadius={95} paddingAngle={3}>
                    {result.rooms.map((_, i) => <Cell key={i} fill={COLORS[i % COLORS.length]} />)}
                  </Pie>
                  <Tooltip formatter={(v) => formatCurrency(Number(v ?? 0), result.currency)} />
                </PieChart>
              </ResponsiveContainer>
            ) : (
              <div className="flex h-full items-center justify-center text-sm text-ink3">No split data</div>
            )}
          </div>
          <div className="space-y-2 px-5 pb-5">
            {(result?.rooms ?? []).map((r, i) => (
              <div key={`${r.room_name}-legend-${i}`} className="flex items-center justify-between text-xs">
                <span className="flex items-center gap-2 text-ink2"><span className="h-2 w-2 rounded-full" style={{ backgroundColor: COLORS[i % COLORS.length] }} />{r.room_name}</span>
                <span className="tabular-nums text-ink3">{formatCurrency(r.cost, result?.currency)}</span>
              </div>
            ))}
          </div>
          <div className="border-t border-line px-5 py-4 text-xs text-ink3">
            <div className="flex items-center gap-2"><Users size={14} /> Includes service charge in total split.</div>
          </div>
        </Card>
      </div>
    </div>
  )
}
