import { useState } from 'react'
import { useQuery, useMutation } from '@tanstack/react-query'
import { ResponsiveContainer, BarChart, Bar, XAxis, YAxis, CartesianGrid } from 'recharts'
import { Download } from 'lucide-react'
import { propertyApi } from '@/api/energy'
import { Card, CardHeader, Spinner } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { ChartTooltip } from '@/components/ui/ChartKit'
import { useToast } from '@/components/ui/toastContext'
import { formatCurrency, MONTH_NAMES } from '@/lib/format'

export function BillsTab({ propertyId }: { propertyId: number }) {
  const toast = useToast()
  const [year, setYear] = useState(new Date().getFullYear())

  const { data, isLoading } = useQuery({
    queryKey: ['property-bills', propertyId, year],
    queryFn: () => propertyApi.bills(propertyId, year),
  })

  const exportCsv = useMutation({
    mutationFn: () => propertyApi.exportBillsCsv(propertyId, year, 'property'),
    onSuccess: () => toast.success(`Bill history for ${year} downloaded.`),
    onError: () => toast.error('Could not export bills.'),
  })

  if (isLoading || !data) return <Spinner />

  const currency = data.currency

  const chartData = data.months.map((m) => ({
    label: MONTH_NAMES[m.month - 1],
    kwh: m.kwh ?? 0,
  }))

  const totalKwh = data.months.reduce((sum, m) => sum + (m.kwh ?? 0), 0)
  const totalCost = data.months.reduce((sum, m) => sum + (m.total ?? 0), 0)

  return (
    <div className="space-y-6">
      <div className="flex items-center justify-between">
        <p className="text-sm text-ink3">
          Year total: <span className="font-display font-semibold text-ink">{totalKwh.toFixed(1)} kWh</span> ·{' '}
          {formatCurrency(totalCost, currency)}
        </p>
        <div className="flex items-center gap-2">
          <select value={year} onChange={(e) => setYear(Number(e.target.value))} className="input w-auto">
            {(data.available_years.length ? data.available_years : [year]).map((y) => (
              <option key={y} value={y}>
                {y}
              </option>
            ))}
          </select>
          <Button variant="secondary" size="sm" loading={exportCsv.isPending} onClick={() => exportCsv.mutate()}>
            <Download size={14} /> Export CSV
          </Button>
        </div>
      </div>

      <Card>
        <CardHeader title={`Monthly kWh — ${year}`} />
        <div className="h-72 p-4">
          <ResponsiveContainer width="100%" height="100%">
            <BarChart data={chartData}>
              <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
              <XAxis dataKey="label" tick={{ fontSize: 11 }} tickLine={false} axisLine={false} />
              <YAxis tick={{ fontSize: 11 }} tickLine={false} axisLine={false} width={40} />
              <ChartTooltip />
              <Bar dataKey="kwh" fill="#2563eb" radius={[4, 4, 0, 0]} />
            </BarChart>
          </ResponsiveContainer>
        </div>
      </Card>

      <Card>
        <div className="overflow-x-auto">
          <table className="w-full text-sm">
            <thead>
              <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                <th className="px-5 py-3">Month</th>
                <th className="px-5 py-3 text-right">kWh</th>
                <th className="px-5 py-3 text-right">Energy cost</th>
                <th className="px-5 py-3 text-right">Service charge</th>
                <th className="px-5 py-3 text-right">Total bill</th>
              </tr>
            </thead>
            <tbody className="divide-y divide-line">
              {data.months.map((m) => (
                <tr key={m.month} className={m.kwh === null ? 'text-ink3' : ''}>
                  <td className="px-5 py-3 font-medium">{MONTH_NAMES[m.month - 1]}</td>
                  <td className="px-5 py-3 text-right tabular-nums">{m.kwh !== null ? m.kwh.toFixed(1) : '—'}</td>
                  <td className="px-5 py-3 text-right tabular-nums">
                    {m.energy_cost !== null ? formatCurrency(m.energy_cost, currency) : '—'}
                  </td>
                  <td className="px-5 py-3 text-right tabular-nums">{m.kwh !== null ? formatCurrency(m.service_charge, currency) : '—'}</td>
                  <td className="px-5 py-3 text-right font-semibold tabular-nums">
                    {m.total !== null ? formatCurrency(m.total, currency) : '—'}
                  </td>
                </tr>
              ))}
            </tbody>
          </table>
        </div>
      </Card>
    </div>
  )
}
