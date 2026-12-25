import { useMemo } from 'react'
import { Tooltip } from 'recharts'
import { useTheme } from '@/lib/themeContext'
import { chartTheme } from '@/lib/motion'

/**
 * Themed Recharts Tooltip using the Volt design language.
 */
export function ChartTooltip() {
  const { theme } = useTheme()
  const t = useMemo(() => chartTheme(theme === 'dark'), [theme])

  return (
    <Tooltip
      cursor={{ stroke: t.grid }}
      contentStyle={{
        backgroundColor: t.tooltipBg,
        border: `1px solid ${t.tooltipBorder}`,
        borderRadius: 12,
        fontSize: 12,
        color: t.text,
        boxShadow: '0 8px 24px rgba(0,0,0,0.25)',
      }}
      itemStyle={{ color: t.text }}
      labelStyle={{ color: t.text, fontWeight: 600, marginBottom: 4 }}
      labelFormatter={(label, payload) => {
        const source = payload?.[0]?.payload?.source
        const tag = source === 'meter_reading' ? 'Metered' : source === 'appliance_estimate' ? 'Estimated' : source === 'mixed' ? 'Mixed' : null
        return tag ? `${label} - ${tag}` : String(label)
      }}
    />
  )
}
