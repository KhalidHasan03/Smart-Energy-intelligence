import { useQuery } from '@tanstack/react-query'
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  XAxis,
  YAxis,
  CartesianGrid,
  PieChart,
  Pie,
  Cell,
} from 'recharts'
import { Users, Building2, Zap, Lightbulb } from 'lucide-react'
import { adminApi } from '@/api/admin'
import { StatCard } from '@/components/ui/StatCard'
import { Card, CardHeader, Spinner } from '@/components/ui/Card'
import { ChartTooltip } from '@/components/ui/ChartKit'
import { formatKwh } from '@/lib/format'

export default function AdminAnalyticsPage() {
  const { data, isLoading } = useQuery({ queryKey: ['admin-analytics'], queryFn: adminApi.analytics })

  if (isLoading || !data) return <Spinner />

  const trend = data.platform_trend_30d.map((d) => ({
    ...d,
    label: new Date(d.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }),
  }))

  const change = data.consumption.change_percent

  return (
    <div>
      <div className="mb-6">
        <h1 className="text-xl font-bold text-ink">System analytics</h1>
        <p className="mt-0.5 text-sm text-ink3">Platform-wide usage and growth.</p>
      </div>

      <div className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Users"
          value={data.totals.users}
          sub={`+${data.totals.new_users_this_month} this month`}
          icon={<Users size={20} />}
        />
        <StatCard
          label="Properties"
          value={data.totals.properties}
          sub={Object.entries(data.totals.properties_by_type)
            .map(([type, count]) => `${count} ${type}`)
            .join(' · ') || '—'}
          icon={<Building2 size={20} />}
        />
        <StatCard
          label="Active appliances"
          value={data.totals.active_appliances}
          icon={<Zap size={20} />}
        />
        <StatCard
          label="Recommendations"
          value={data.recommendations_generated}
          sub={`${data.recommendations_completed} completed`}
          tone="success"
          icon={<Lightbulb size={20} />}
        />
      </div>

      <div className="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader
            title="Platform consumption"
            subtitle={
              change === null
                ? 'Last 30 days'
                : `${change >= 0 ? '+' : ''}${change}% vs last month`
            }
          />
          <div className="h-72 p-4">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={trend}>
                <defs>
                  <linearGradient id="platformGradient" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="#7c3aed" stopOpacity={0.25} />
                    <stop offset="100%" stopColor="#7c3aed" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <CartesianGrid strokeDasharray="3 3" stroke="#f0f0f0" />
                <XAxis dataKey="label" tick={{ fontSize: 11 }} tickLine={false} axisLine={false} interval={5} />
                <YAxis tick={{ fontSize: 11 }} tickLine={false} axisLine={false} width={40} />
                <ChartTooltip />
                <Area type="monotone" dataKey="kwh" stroke="#7c3aed" strokeWidth={2} fill="url(#platformGradient)" />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </Card>

        <Card>
          <CardHeader title="Appliance mix" subtitle="Estimated daily kWh by category" />
          <div className="h-72 p-4">
            {data.appliance_mix_by_category.length ? (
              <ResponsiveContainer width="100%" height="100%">
                <PieChart>
                  <Pie
                    data={data.appliance_mix_by_category}
                    dataKey="daily_kwh"
                    nameKey="category"
                    innerRadius={55}
                    outerRadius={90}
                    paddingAngle={3}
                  >
                    {data.appliance_mix_by_category.map((entry, i) => (
                      <Cell key={i} fill={entry.color || '#94a3b8'} />
                    ))}
                  </Pie>
                  <ChartTooltip />
                </PieChart>
              </ResponsiveContainer>
            ) : (
              <p className="pt-16 text-center text-sm text-ink3">No appliance data yet.</p>
            )}
          </div>
        </Card>
      </div>

      <Card className="mt-6">
        <CardHeader title="Top consuming properties" subtitle="Current month" />
        {data.top_properties.length ? (
          <div className="divide-y divide-line">
            {data.top_properties.map((p, i) => (
              <div key={p.id} className="flex items-center justify-between px-5 py-3.5">
                <div className="flex items-center gap-3">
                  <span className="w-5 text-xs font-bold text-ink3">#{i + 1}</span>
                  <span className="text-sm font-medium">{p.name}</span>
                </div>
                <span className="text-sm font-semibold tabular-nums">{formatKwh(p.kwh)}</span>
              </div>
            ))}
          </div>
        ) : (
          <p className="px-5 py-8 text-center text-sm text-ink3">No consumption recorded this month.</p>
        )}
      </Card>
    </div>
  )
}
