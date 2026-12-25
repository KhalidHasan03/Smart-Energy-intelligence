import { useQuery } from '@tanstack/react-query'
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,

  CartesianGrid,
} from 'recharts'
import { Zap, Wallet, Gauge } from 'lucide-react'
import { propertyApi } from '@/api/energy'
import { StatCard } from '@/components/ui/StatCard'
import { Card, CardHeader, Badge, Spinner } from '@/components/ui/Card'
import { ChartTooltip } from '@/components/ui/ChartKit'
import { formatCurrency, formatKwh } from '@/lib/format'
import { BillSimulator } from '../components/BillSimulator'

export function OverviewTab({ propertyId }: { propertyId: number }) {
  const summary = useQuery({ queryKey: ['property-summary', propertyId], queryFn: () => propertyApi.summary(propertyId) })
  const consumption = useQuery({
    queryKey: ['property-consumption', propertyId],
    queryFn: () => propertyApi.consumption(propertyId, { group_by: 'day' }),
  })

  if (summary.isLoading || consumption.isLoading) return <Spinner />

  const s = summary.data
  if (!s) return null

  const currency = s.tariff.currency
  const trend = (consumption.data?.data ?? []).map((d) => ({
    ...d,
    label: new Date(d.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }),
  }))

  return (
    <div className="space-y-6">
      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard label="Today" value={formatKwh(s.today_kwh)} icon={<Zap size={20} />} />
        <StatCard
          label="This month"
          value={formatKwh(s.current_month.kwh)}
          sub={`${formatCurrency(s.current_month.total, currency)} so far`}
          tone="warning"
          icon={<Gauge size={20} />}
        />
        <StatCard
          label="Projected bill"
          value={formatCurrency(s.projected_month.total, currency)}
          sub={`by end of ${new Date().toLocaleDateString(undefined, { month: 'long' })}`}
          icon={<Wallet size={20} />}
        />
        <StatCard
          label="Last month"
          value={formatKwh(s.last_month.kwh)}
          sub={formatCurrency(s.last_month.total, currency)}
          tone="success"
          icon={<Wallet size={20} />}
        />
      </div>

      {!s.current_month.is_projected && s.projected_month.is_projected && (
        <p className="text-xs text-ink3">Bill projection assumes your current daily average continues through month end.</p>
      )}

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader title="Daily consumption" subtitle="Last 30 days" />
          <div className="h-72 p-4">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={trend}>
                <defs>
                  <linearGradient id="propGradient" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="#2563eb" stopOpacity={0.25} />
                    <stop offset="100%" stopColor="#2563eb" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
                <XAxis dataKey="label" tick={{ fontSize: 11 }} tickLine={false} axisLine={false} interval={5} />
                <YAxis tick={{ fontSize: 11 }} tickLine={false} axisLine={false} width={40} />
                <ChartTooltip />
                <Area type="monotone" dataKey="total_kwh" stroke="#2563eb" strokeWidth={2} fill="url(#propGradient)" />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </Card>

        <Card>
          <CardHeader
            title="Tariff"
            action={s.tariff.is_default ? <Badge color="amber">Platform default</Badge> : <Badge color="green">Custom</Badge>}
          />
          <div className="space-y-3 px-5 py-4">
            <div>
              <p className="text-xs uppercase tracking-wide text-ink3">Rate per kWh</p>
              <p className="mt-0.5 text-lg font-bold">{formatCurrency(s.tariff.rate_per_kwh, currency)}</p>
            </div>
            <div>
              <p className="text-xs uppercase tracking-wide text-ink3">Service charge</p>
              <p className="mt-0.5 text-lg font-bold">{formatCurrency(s.tariff.service_charge, currency)}</p>
            </div>
            <div className="border-t border-line pt-3">
              <p className="text-xs uppercase tracking-wide text-ink3">Month-to-date cost</p>
              <p className="mt-0.5 text-lg font-bold text-accent-300">
                {formatCurrency(s.current_month.energy_cost, currency)}
              </p>
              <p className="text-xs text-ink3">+ {formatCurrency(s.current_month.service_charge, currency)} service charge</p>
            </div>
          </div>
        </Card>
      </div>

      <BillSimulator propertyId={propertyId} currency={currency} />
    </div>
  )
}
