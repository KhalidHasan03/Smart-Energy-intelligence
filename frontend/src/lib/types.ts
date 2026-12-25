export type Role = 'user' | 'admin'

export interface User {
  id: number
  name: string
  email: string
  role: Role
  created_at?: string
}

export interface Property {
  id: number
  name: string
  type: 'home' | 'hostel' | 'office'
  address?: string | null
  city?: string | null
  country?: string | null
  currency: string
  occupants: number
  area_sqft?: number | null
  has_rooms: boolean
  is_active: boolean
  rooms_count?: number
  appliances_count?: number
}

export interface Room {
  id: number
  property_id: number
  name: string
  room_type?: string | null
  floor: number
  appliances_count?: number
}

export interface ApplianceCategory {
  id: number
  name: string
  slug: string
  icon?: string | null
  color?: string | null
  is_active: boolean
  appliances_count?: number
}

export interface Appliance {
  id: number
  property_id: number
  room_id?: number | null
  room?: Room | null
  category?: ApplianceCategory | null
  appliance_category_id: number
  name: string
  brand?: string | null
  model?: string | null
  wattage: number
  quantity: number
  avg_hours_per_day: number
  purchase_year?: number | null
  star_rating?: number | null
  is_active: boolean
  daily_kwh: number
  monthly_kwh: number
}

export interface Tariff {
  id: number
  rate_per_kwh: number
  service_charge: number
  currency: string
  effective_from: string
}

export interface Bill {
  kwh: number
  energy_cost: number
  service_charge: number
  total: number
  currency: string
  is_projected: boolean
  actual_kwh_to_date?: number
  actual_cost_to_date?: number
}

export interface PropertySummary {
  property: Property
  tariff: { rate_per_kwh: number; service_charge: number; currency: string; is_default: boolean }
  current_month: Bill
  projected_month: Bill
  last_month: Bill
  today_kwh: number
}

export interface DailyConsumption {
  date: string
  total_kwh: number
  total_cost: number
  source: string
}

export interface MeterReading {
  id: number
  reading_date: string
  reading_value: number
  previous_value: number | null
  consumed_kwh: number | null
  notes?: string | null
}

export interface Alert {
  id: number
  property_id: number
  property_name?: string
  type: string
  severity: 'info' | 'warning' | 'critical'
  title: string
  message: string
  triggered_at: string
  read_at: string | null
  is_read: boolean
}

export interface Recommendation {
  id: number
  property_id: number
  appliance_id?: number | null
  rule_key: string
  title: string
  body: string
  category?: string | null
  estimated_monthly_savings_kwh: number
  applied_savings_kwh?: number | null
  applied_savings_money?: number | null
  currency?: string | null
  co2_kg_saved?: number | null
  priority: 'low' | 'medium' | 'high'
  status: string
  generated_at: string
  applied_at?: string | null
  resolved_at?: string | null
}

export interface RecommendationImpact {
  property_id: number
  currency: string
  counts: {
    total: number
    new: number
    viewed: number
    dismissed: number
    completed: number
    applied: number
  }
  potential: { kwh: number }
  realized: { kwh: number; money: number; co2_kg: number }
}

export interface DashboardData {
  has_properties: boolean
  properties?: PropertySummaryLite[]
  totals?: {
    today_kwh: number
    current_month_kwh: number
    current_month_cost: number
    projected_month_cost: number
    last_month_kwh: number
    month_over_month_change_percent: number | null
    primary_currency: string
  }
  trend_30d?: { date: string; kwh: number }[]
  trend_30d_detailed?: { date: string; kwh: number; source: 'meter_reading' | 'appliance_estimate' | 'mixed' | null; metered_kwh: number; estimated_kwh: number }[]
  today_vs_7day_avg?: { today: number; avg7: number; delta_percent: number | null }
  potential_savings?: { kwh: number; money: number; currency: string }
  top_recommendations?: { id: number; property_id: number; rule_key: string; title: string; category?: string | null; priority: 'low' | 'medium' | 'high'; estimated_monthly_savings_kwh: number }[]
  appliance_breakdown?: { category: string; color: string | null; daily_kwh: number }[]
  recent_alerts?: Alert[]
  unread_alerts?: number
  new_recommendations?: number
}

interface PropertySummaryLite {
  property: Property
  currency: string
  today_kwh: number
  current_month_kwh: number
  current_month_cost: number
  projected_month_cost: number
  last_month_kwh: number
}

export interface AdminAnalytics {
  totals: {
    users: number
    new_users_this_month: number
    properties: number
    properties_by_type: Record<string, number>
    active_appliances: number
  }
  consumption: {
    this_month_kwh: number
    last_month_kwh: number
    change_percent: number | null
  }
  top_properties: { id: number; name: string; kwh: number }[]
  platform_trend_30d: { date: string; kwh: number }[]
  appliance_mix_by_category: { category: string; color: string | null; daily_kwh: number }[]
  recommendations_generated: number
  recommendations_completed: number
}
export interface BillSimulationImpact {
  appliance_id: number
  name: string
  category?: string | null
  room?: string | null
  baseline_hours_per_day: number
  simulated_hours_per_day: number
  baseline_daily_kwh: number
  simulated_daily_kwh: number
  monthly_delta_kwh: number
  monthly_delta_cost: number
}

export interface BillSimulationWarning {
  type: string
  severity: 'info' | 'warning' | 'critical'
  message: string
  threshold_kwh?: number
  projected_kwh?: number
}

export interface BillSimulation {
  property_id: number
  period: {
    month: number
    year: number
    days_elapsed: number
    days_in_month: number
    remaining_days: number
  }
  tariff: {
    rate_per_kwh: number
    service_charge: number
    currency: string
    is_default: boolean
  }
  baseline: {
    actual_kwh_to_date: number
    daily_kwh: number
    projected_month_kwh: number
    projected_month_cost: number
  }
  simulated: {
    daily_kwh: number
    projected_month_kwh: number
    projected_month_cost: number
  }
  delta: {
    kwh: number
    cost: number
    percent: number
  }
  last_month: {
    kwh: number
    total: number
  }
  threshold_kwh: number | null
  warnings: BillSimulationWarning[]
  appliance_impacts: BillSimulationImpact[]
}

export interface BillSplitRoom {
  room_id: number | null
  room_name: string
  appliance_count: number
  estimated_daily_kwh: number
  kwh: number
  cost: number
  share_percent: number
  people_count: number
  share_per_person: number
}

export interface BillSplitResult {
  property_id: number
  period: 'current_month' | 'projected'
  period_label: string
  mode: 'by_usage' | 'equal_people'
  currency: string
  tariff: {
    rate_per_kwh: number
    service_charge: number
    currency: string
  }
  totals: {
    kwh: number
    energy_cost: number
    service_charge: number
    cost: number
    people_count: number
    cost_per_person: number
  }
  rooms: BillSplitRoom[]
  reconciliation: {
    rooms_cost_sum: number
    rooms_kwh_sum: number
    total_cost: number
    balanced: boolean
  }
}
