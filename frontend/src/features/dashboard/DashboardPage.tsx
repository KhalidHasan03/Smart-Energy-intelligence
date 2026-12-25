import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router-dom'
import { motion } from 'framer-motion'
import {
  ResponsiveContainer,
  AreaChart,
  Area,
  BarChart,
  Bar,
  PieChart,
  Pie,
  Cell,
} from 'recharts'
import { Zap, Wallet, TrendingDown, TrendingUp, BellRing, Lightbulb, ArrowRight, Activity, CheckCircle2 } from 'lucide-react'
import { dashboardApi } from '@/api/dashboard'
import { recommendationApi } from '@/api/energy'
import { StatCard } from '@/components/ui/StatCard'
import { Card, CardHeader, Badge, EmptyState } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { DashboardSkeleton } from '@/components/ui/Skeleton'
import { AnimatedCounter, Gauge } from '@/components/ui/DataViz'
import { ChartTooltip } from '@/components/ui/ChartKit'
import { formatCurrency, formatKwh, relativeTime, currencySymbol } from '@/lib/format'
import { staggerContainer, fadeUp, chartTheme } from '@/lib/motion'
import { useTheme } from '@/lib/themeContext'
import { useToast } from '@/components/ui/toastContext'
import { BillSimulator } from '@/features/properties/components/BillSimulator'

export default function DashboardPage() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const { data, isLoading } = useQuery({ queryKey: ['dashboard'], queryFn: dashboardApi.get })
  const primaryPropertyId = data?.properties?.[0]?.property.id ?? null
  const { data: topRecommendations } = useQuery({
    queryKey: ['dashboard-recommendations', primaryPropertyId],
    queryFn: () => recommendationApi.list(primaryPropertyId!),
    enabled: primaryPropertyId !== null,
  })
  const apply = useMutation({
    mutationFn: (id: number) => recommendationApi.apply(id),
    onSuccess: () => {
      toast.success('Recommendation applied. Savings recorded.')
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['dashboard-recommendations', primaryPropertyId] })
      queryClient.invalidateQueries({ queryKey: ['recommendation-impact'] })
    },
  })
  const { theme } = useTheme()
  const ct = chartTheme(theme === 'dark')

  if (isLoading) return <DashboardSkeleton />
  if (!data) return null

  if (!data.has_properties) {
    return (
      <Card className="mx-auto max-w-xl">
        <EmptyState
          icon={<Zap size={30} />}
          title="Welcome to SmartEnergy"
          description="Add your first property to start tracking electricity consumption and estimating bills."
          action={
            <Link to="/properties">
              <Button>Add your first property</Button>
            </Link>
          }
        />
      </Card>
    )
  }

  const totals = data.totals!
  const currency = totals.primary_currency
  const momChange = totals.month_over_month_change_percent

  // Bill progress: actual vs projection (how much of the projected bill is already accrued).
  const billProgress = totals.projected_month_cost > 0
    ? (totals.current_month_cost / totals.projected_month_cost) * 100
    : 0

  const trendSource = data.trend_30d_detailed ?? data.trend_30d ?? []
  const trend = trendSource.map((d) => ({
    ...d,
    label: new Date(d.date).toLocaleDateString(undefined, { month: 'short', day: 'numeric' }),
  }))

  // Month-over-month comparison bars.
  const momBars = [
    { name: 'Last month', kwh: Number(totals.last_month_kwh.toFixed(1)), fill: '#3b4a68' },
    {
      name: 'This month',
      kwh: Number(totals.current_month_kwh.toFixed(1)),
      fill: momChange !== null && momChange > 10 ? '#f59e0b' : '#22d3ee',
    },
  ]

  const breakdown = data.appliance_breakdown ?? []
  const topTips = (data.top_recommendations ?? topRecommendations ?? []).slice(0, 3)
  const potentialKwh = data.potential_savings?.kwh ?? (topRecommendations ?? []).reduce((sum, r) => sum + r.estimated_monthly_savings_kwh, 0)
  const potentialMoney = data.potential_savings?.money ?? 0
  const avg7 = data.today_vs_7day_avg?.avg7 ?? 0
  const todayDelta = data.today_vs_7day_avg?.delta_percent ?? null

  return (
    <motion.div variants={staggerContainer} initial="hidden" animate="show" className="space-y-6">
      {/* Hero energy strip */}
      <motion.div variants={fadeUp}>
        <div className="panel relative overflow-hidden p-6 sm:p-8">
          <div className="grid-texture absolute inset-0 opacity-60" />
          <div className="pointer-events-none absolute -right-16 -top-24 h-72 w-72 rounded-full bg-accent-400/[0.07] blur-3xl" />

          <div className="relative flex flex-wrap items-center justify-between gap-8">
            <div className="min-w-0">
              <p className="flex items-center gap-2 text-[11px] font-semibold uppercase tracking-[0.16em] text-accent-400">
                <span className="inline-block h-1.5 w-1.5 rounded-full bg-accent-400 shadow-glow-sm" />
                Live energy overview
              </p>
              <p className="mt-3 font-display text-[52px] font-bold leading-none tracking-tight text-ink">
                <AnimatedCounter value={totals.today_kwh} decimals={1} />
                <span className="ml-2 text-lg font-medium text-ink3">kWh today</span>
              </p>

              <div className="mt-5 flex flex-wrap items-center gap-x-6 gap-y-2 text-sm">
                <span className="text-ink2">
                  Month so far: <strong className="font-semibold tabular-nums">{formatKwh(totals.current_month_kwh)}</strong>
                </span>
                {momChange === null ? (
                  <span className="text-ink3">No comparison yet</span>
                ) : (
                  <span className={clsxMom(momChange)}>
                    {momChange > 0 ? <TrendingUp size={13} /> : <TrendingDown size={13} />}
                    {Math.abs(momChange)}% vs last month
                  </span>
                )}
              </div>
            </div>

            <div className="flex items-center gap-8">
              <Gauge
                percent={billProgress}
                size={132}
                label={`${Math.round(billProgress)}%`}
                sublabel="of projected bill"
              />
              <div>
                <p className="text-[11px] font-semibold uppercase tracking-[0.14em] text-ink3">Projected bill</p>
                <p className="mt-1.5 font-display text-3xl font-bold tracking-tight text-ink">
                  <AnimatedCounter
                    value={totals.projected_month_cost}
                    decimals={2}
                    prefix={currencySymbol(currency)}
                  />
                </p>
                <p className="mt-1 text-xs text-ink3">
                  <span className="tabular-nums">{formatCurrency(totals.current_month_cost, currency)}</span> accrued -{' '}
                  {new Date().toLocaleDateString(undefined, { month: 'long' })}
                </p>
              </div>
            </div>
          </div>
        </div>
      </motion.div>

      {/* KPI cards */}
      <motion.div variants={fadeUp} className="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard
          label="Projected bill"
          value={formatCurrency(totals.projected_month_cost, currency)}
          sub={`To date: ${formatCurrency(totals.current_month_cost, currency)}`}
          tone="warning"
          icon={<Wallet size={19} />}
        />
        <StatCard
          label="Today vs 7-day avg"
          value={formatKwh(totals.today_kwh)}
          sub={avg7 > 0 ? `7-day avg ${formatKwh(avg7, 2)}${todayDelta !== null ? ` (${todayDelta > 0 ? '+' : ''}${todayDelta.toFixed(1)}%)` : ''}` : 'No 7-day baseline yet'}
          tone={todayDelta !== null && todayDelta > 0 ? 'danger' : 'success'}
          icon={<Activity size={19} />}
        />
        <StatCard
          label="Active alerts"
          value={String(data.unread_alerts ?? 0)}
          sub={(data.unread_alerts ?? 0) > 0 ? 'Needs attention' : 'All clear'}
          tone={(data.unread_alerts ?? 0) > 0 ? 'danger' : 'default'}
          icon={<BellRing size={19} />}
        />
        <StatCard
          label="Potential savings"
          value={formatCurrency(potentialMoney, data.potential_savings?.currency ?? currency)}
          sub={`${formatKwh(potentialKwh, 1)}/month available`}
          tone="success"
          icon={<Lightbulb size={19} />}
        />
      </motion.div>

      {/* Charts row */}
      <motion.div variants={fadeUp} className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card className="lg:col-span-2">
          <CardHeader
            title="Consumption trend"
            subtitle="Last 30 days - all properties combined"
            action={
              <div className="flex items-center gap-3 text-[11px] text-ink3">
                <span className="flex items-center gap-1.5"><span className="h-2 w-2 rounded-full bg-cyan-400" />Metered</span>
                <span className="flex items-center gap-1.5"><span className="h-2 w-2 rounded-full bg-amber-400" />Estimated</span>
                <span className="flex items-center gap-1.5"><span className="h-2 w-2 rounded-full bg-violet-400" />Mixed</span>
              </div>
            }
          />
          <div className="h-72 px-3 pb-3 pt-4">
            <ResponsiveContainer width="100%" height="100%">
              <AreaChart data={trend}>
                <defs>
                  <linearGradient id="accentFill" x1="0" y1="0" x2="0" y2="1">
                    <stop offset="0%" stopColor="#22d3ee" stopOpacity={0.28} />
                    <stop offset="100%" stopColor="#22d3ee" stopOpacity={0} />
                  </linearGradient>
                </defs>
                <Area
                  type="monotone"
                  dataKey="kwh"
                  stroke="#22d3ee"
                  strokeWidth={2.5}
                  fill="url(#accentFill)"
                  dot={(props: any) => {
                    const { cx = 0, cy = 0, payload } = props
                    const source = payload?.source
                    const color = source === 'meter_reading' ? ct.metered : source === 'appliance_estimate' ? ct.estimated : source === 'mixed' ? ct.mixed : null
                    if (!color) return <circle cx={cx} cy={cy} r={0} />
                    return <circle cx={cx} cy={cy} r={3} fill={color} stroke="rgba(0,0,0,0.2)" strokeWidth={1} />
                  }}
                  activeDot={{ r: 4, fill: '#22d3ee', stroke: ct.tooltipBg, strokeWidth: 2 }}
                />
                <ChartTooltip />
              </AreaChart>
            </ResponsiveContainer>
          </div>
        </Card>

        <Card>
          <CardHeader title="Usage by category" subtitle="Estimated daily share" />
          <div className="relative h-72 px-3 pb-3 pt-2">
            {breakdown.length > 0 ? (
              <>
                <ResponsiveContainer width="100%" height="100%">
                  <PieChart>
                    <Pie
                      data={breakdown}
                      dataKey="daily_kwh"
                      nameKey="category"
                      innerRadius={62}
                      outerRadius={92}
                      paddingAngle={4}
                      strokeWidth={0}
                    >
                      {breakdown.map((entry, i) => (
                        <Cell key={i} fill={entry.color || '#475569'} />
                      ))}
                    </Pie>
                    <ChartTooltip />
                  </PieChart>
                </ResponsiveContainer>
                {/* center label */}
                <div className="pointer-events-none absolute inset-0 flex flex-col items-center justify-center">
                  <span className="font-display text-lg font-bold tabular-nums text-ink">
                    {breakdown.reduce((s, b) => s + b.daily_kwh, 0).toFixed(1)}
                  </span>
                  <span className="text-[10px] uppercase tracking-wider text-ink3">kWh / day</span>
                </div>
              </>
            ) : (
              <EmptyState title="No appliances yet" description="Add appliances to see the breakdown." />
            )}
          </div>
        </Card>
      </motion.div>

      {/* Month comparison + properties */}
      <motion.div variants={fadeUp} className="grid grid-cols-1 gap-6 lg:grid-cols-3">
        <Card>
          <CardHeader title="Month comparison" subtitle="Total kWh, last vs current" />
          <div className="h-64 px-3 pb-3 pt-4">
            <ResponsiveContainer width="100%" height="100%">
              <BarChart data={momBars} layout="vertical" margin={{ left: 12 }}>
                <Bar dataKey="kwh" radius={[0, 8, 8, 0]} barSize={26}>
                  {momBars.map((entry, i) => (
                    <Cell key={i} fill={entry.fill} />
                  ))}
                </Bar>
                <ChartTooltip />
              </BarChart>
            </ResponsiveContainer>
            <div className="-mt-2 space-y-1.5 px-4 pb-3">
              {momBars.map((m) => (
                <div key={m.name} className="flex items-center justify-between text-xs">
                  <span className="flex items-center gap-2 text-ink3">
                    <span className="h-2 w-2 rounded-full" style={{ backgroundColor: m.fill }} />
                    {m.name}
                  </span>
                  <span className="font-medium tabular-nums text-ink2">{m.kwh.toFixed(1)} kWh</span>
                </div>
              ))}
            </div>
          </div>
        </Card>

        <Card className="lg:col-span-2">
          <CardHeader
            title="Your properties"
            action={
              <Link to="/properties" className="flex items-center gap-1 text-xs font-medium text-accent-400 hover:text-accent-300">
                Manage <ArrowRight size={13} />
              </Link>
            }
          />
          <div className="divide-y divide-line">
            {data.properties?.map((p) => (
              <Link
                key={p.property.id}
                to={`/properties/${p.property.id}`}
                className="group flex items-center justify-between px-6 py-4 transition hover:bg-panel/60"
              >
                <div>
                  <p className="text-sm font-medium capitalize text-ink">
                    {p.property.name}
                    <span className="ml-2 text-xs normal-case text-ink3">{p.property.type}</span>
                  </p>
                  <p className="mt-0.5 text-xs tabular-nums text-ink3">
                    Today {formatKwh(p.today_kwh)} · last month {formatKwh(p.last_month_kwh)}
                  </p>
                </div>
                <div className="text-right">
                  <p className="font-display text-sm font-semibold tabular-nums text-ink">
                    {formatCurrency(p.projected_month_cost, p.currency)}
                  </p>
                  <p className="text-xs text-ink3">projected</p>
                </div>
              </Link>
            ))}
          </div>
        </Card>
      </motion.div>

      {/* Recent alerts */}
      <motion.div variants={fadeUp}>
        <Card>
          <CardHeader
            title="Recent alerts"
            action={
              <Link to="/alerts" className="flex items-center gap-1 text-xs font-medium text-accent-400 hover:text-accent-300">
                View all <ArrowRight size={13} />
              </Link>
            }
          />
          {data.recent_alerts?.length ? (
            <div className="divide-y divide-line">
              {data.recent_alerts.map((a) => (
                <div key={a.id} className="flex items-start justify-between gap-4 px-6 py-4">
                  <div className="min-w-0">
                    <div className="flex items-center gap-2">
                      <Badge color={a.severity === 'critical' ? 'red' : a.severity === 'warning' ? 'amber' : 'blue'}>
                        {a.type.replace(/_/g, ' ')}
                      </Badge>
                      {a.property_name && <span className="text-xs text-ink3">{a.property_name}</span>}
                    </div>
                    <p className="mt-1.5 truncate text-sm font-medium text-ink">{a.title}</p>
                    <p className="mt-0.5 line-clamp-1 text-xs text-ink3">{a.message}</p>
                  </div>
                  <span className="shrink-0 text-xs text-ink3">{relativeTime(a.triggered_at)}</span>
                </div>
              ))}
            </div>
          ) : (
            <EmptyState title="No alerts" description="You're all caught up — usage looks healthy." />
          )}
        </Card>
      </motion.div>

      {data.properties?.[0] && (
        <motion.div variants={fadeUp}>
          <BillSimulator propertyId={data.properties[0].property.id} currency={data.properties[0].currency} compact />
        </motion.div>
      )}

      {/* recommendations nudge + top actions */}
      {topTips.length > 0 ? (
        <motion.div variants={fadeUp}>
          <Card>
            <CardHeader
              title="Potential savings"
              subtitle={`~${formatKwh(potentialKwh, 1)}/month across ${topRecommendations?.length ?? 0} actionable tips`}
              action={
                <Link to="/recommendations" className="flex items-center gap-1 text-xs font-semibold text-accent-400 hover:underline">
                  View all <ArrowRight size={14} />
                </Link>
              }
            />
            <div className="grid grid-cols-1 gap-3 px-6 pb-5 md:grid-cols-3">
              {topTips.map((tip) => (
                <div key={tip.id} className="flex flex-col justify-between rounded-xl border border-line bg-panel/40 p-4">
                  <div>
                    <div className="flex items-start justify-between gap-2">
                      <span className="text-sm font-semibold text-ink">{tip.title}</span>
                      <Badge color={tip.priority === 'high' ? 'red' : tip.priority === 'medium' ? 'amber' : 'gray'}>{tip.priority}</Badge>
                    </div>
                    <p className="mt-2 text-xs text-ink3">~{formatKwh(tip.estimated_monthly_savings_kwh, 1)}/month saving</p>
                  </div>
                  <div className="mt-3 flex items-center justify-between">
                    <Button size="sm" variant="secondary" loading={apply.isPending} onClick={() => apply.mutate(tip.id)}>
                      <CheckCircle2 size={14} /> Mark applied
                    </Button>
                    <Link to="/recommendations" className="flex items-center gap-1 text-xs font-semibold text-accent-400 hover:underline">
                      View <ArrowRight size={13} />
                    </Link>
                  </div>
                </div>
              ))}
            </div>
          </Card>
        </motion.div>
      ) : (data.new_recommendations ?? 0) > 0 ? (
        <motion.div variants={fadeUp}>
          <Link
            to="/recommendations"
            className="group flex items-center justify-between rounded-2xl border border-accent-400/25 bg-gradient-to-r from-accent-400/[0.08] to-transparent px-6 py-4 transition hover:border-accent-400/40"
          >
            <span className="flex items-center gap-3">
              <Lightbulb size={20} className="text-accent-400" />
              <span>
                <span className="block text-sm font-semibold text-ink">
                  {data.new_recommendations} new energy-saving recommendation{data.new_recommendations !== 1 ? 's' : ''}
                </span>
                <span className="block text-xs text-ink3">Personalized tips are waiting for you</span>
              </span>
            </span>
            <ArrowRight size={18} className="text-accent-400 transition-transform group-hover:translate-x-1" />
          </Link>
        </motion.div>
      ) : null}
    </motion.div>
  )
}

function clsxMom(change: number): string {
  const base = 'inline-flex items-center gap-1 font-semibold '
  return change > 0 ? `${base} text-ember-400` : `${base} text-emerald-400`
}
