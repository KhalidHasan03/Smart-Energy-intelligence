import { api } from './client'
import type {
  Appliance,
  ApplianceCategory,
  BillSimulation,
  DailyConsumption,
  MeterReading,
  Property,
  PropertySummary,
  Recommendation,
  Room,
  Tariff,
} from '@/lib/types'

type ListResponse<T> = { data: T[] }

export interface BillMonth {
  month: number
  kwh: number | null
  energy_cost: number | null
  service_charge: number
  total: number | null
}

export interface PlatformDefaults {
  currency: string
  tariff_rate: number
  service_charge: number
}

export const propertyApi = {
  list: async (): Promise<Property[]> => {
    const { data } = await api.get<ListResponse<Property>>('/properties')
    return data.data
  },

  get: async (id: number): Promise<Property> => {
    const { data } = await api.get<{ data: Property }>(`/properties/${id}`)
    return data.data
  },

  create: async (payload: Record<string, unknown>): Promise<Property> => {
    const { data } = await api.post<{ data: Property }>('/properties', payload)
    return data.data
  },

  update: async (id: number, payload: Record<string, unknown>): Promise<Property> => {
    const { data } = await api.put<{ data: Property }>(`/properties/${id}`, payload)
    return data.data
  },

  remove: async (id: number) => {
    await api.delete(`/properties/${id}`)
  },

  summary: async (id: number): Promise<PropertySummary> =>
    (await api.get<PropertySummary>(`/properties/${id}/summary`)).data,

  consumption: async (
    id: number,
    params: { from?: string; to?: string; group_by?: 'day' | 'month' },
  ): Promise<{ from: string; to: string; group_by: string; data: DailyConsumption[] }> =>
    (await api.get(`/properties/${id}/consumption`, { params })).data,

  bills: async (
    id: number,
    year: number,
  ): Promise<{ year: number; available_years: number[]; currency: string; months: BillMonth[] }> =>
    (await api.get(`/properties/${id}/bills`, { params: { year } })).data,

  exportBillsCsv: async (id: number, year: number, name: string): Promise<void> => {
    const response = await api.get(`/properties/${id}/bills/export`, {
      params: { year },
      responseType: 'blob',
    })
    const url = URL.createObjectURL(response.data as Blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `bills-${name.replace(/\s+/g, '-').toLowerCase()}-${year}.csv`
    link.click()
    URL.revokeObjectURL(url)
  },
}

export const platformApi = {
  defaults: async (): Promise<PlatformDefaults> => (await api.get<PlatformDefaults>('/defaults')).data,
}

export const roomApi = {
  list: async (propertyId: number): Promise<Room[]> => {
    const { data } = await api.get<ListResponse<Room>>(`/properties/${propertyId}/rooms`)
    return data.data
  },
  create: async (propertyId: number, payload: Record<string, unknown>): Promise<Room> => {
    const { data } = await api.post<{ data: Room }>(`/properties/${propertyId}/rooms`, payload)
    return data.data
  },
  update: async (propertyId: number, id: number, payload: Record<string, unknown>): Promise<Room> => {
    const { data } = await api.put<{ data: Room }>(`/properties/${propertyId}/rooms/${id}`, payload)
    return data.data
  },
  remove: async (propertyId: number, id: number) => {
    await api.delete(`/properties/${propertyId}/rooms/${id}`)
  },
}

export const applianceApi = {
  list: async (propertyId: number): Promise<Appliance[]> => {
    const { data } = await api.get<ListResponse<Appliance>>(`/properties/${propertyId}/appliances`)
    return data.data
  },
  create: async (propertyId: number, payload: Record<string, unknown>): Promise<Appliance> => {
    const { data } = await api.post<{ data: Appliance }>(`/properties/${propertyId}/appliances`, payload)
    return data.data
  },
  update: async (propertyId: number, id: number, payload: Record<string, unknown>): Promise<Appliance> => {
    const { data } = await api.put<{ data: Appliance }>(`/properties/${propertyId}/appliances/${id}`, payload)
    return data.data
  },
  toggle: async (propertyId: number, id: number): Promise<Appliance> => {
    const { data } = await api.patch<{ data: Appliance }>(`/properties/${propertyId}/appliances/${id}/toggle`)
    return data.data
  },
  remove: async (propertyId: number, id: number) => {
    await api.delete(`/properties/${propertyId}/appliances/${id}`)
  },
}

export const tariffApi = {
  list: async (propertyId: number): Promise<Tariff[]> => {
    const { data } = await api.get<ListResponse<Tariff>>(`/properties/${propertyId}/tariffs`)
    return data.data
  },
  create: async (propertyId: number, payload: Record<string, unknown>): Promise<Tariff> => {
    const { data } = await api.post<{ data: Tariff }>(`/properties/${propertyId}/tariffs`, payload)
    return data.data
  },
}

export const readingApi = {
  list: async (propertyId: number): Promise<MeterReading[]> => {
    const { data } = await api.get<ListResponse<MeterReading>>(`/properties/${propertyId}/readings`)
    return data.data
  },
  create: async (propertyId: number, payload: Record<string, unknown>): Promise<MeterReading> => {
    const { data } = await api.post<{ data: MeterReading }>(`/properties/${propertyId}/readings`, payload)
    return data.data
  },
}

export const categoryApi = {
  list: async (): Promise<ApplianceCategory[]> => {
    const { data } = await api.get<ListResponse<ApplianceCategory>>('/categories')
    return data.data
  },
}

export const recommendationApi = {
  list: async (propertyId: number): Promise<Recommendation[]> => {
    const { data } = await api.get<ListResponse<Recommendation>>(`/properties/${propertyId}/recommendations`)
    return data.data
  },
  generate: async (propertyId: number) => {
    const { data } = await api.post(`/properties/${propertyId}/recommendations/generate`)
    return data as { message: string; created: Recommendation[] }
  },
  updateStatus: async (id: number, status: string): Promise<Recommendation> => {
    const { data } = await api.patch<{ data: Recommendation }>(`/recommendations/${id}`, { status })
    return data.data
  },
  apply: async (id: number): Promise<Recommendation> => {
    const { data } = await api.post<{ data: Recommendation }>(`/recommendations/${id}/apply`)
    return data.data
  },
  impact: async (propertyId: number): Promise<import('@/lib/types').RecommendationImpact> => {
    const { data } = await api.get<{ data: import('@/lib/types').RecommendationImpact }>(
      `/properties/${propertyId}/recommendations/impact`,
    )
    return data.data
  },
}

export const simulatorApi = {
  simulate: async (
    propertyId: number,
    overrides: Record<string, number> = {},
  ): Promise<BillSimulation> => {
    const { data } = await api.post<{ data: BillSimulation }>(
      `/properties/${propertyId}/bill-simulator`,
      { overrides },
    )
    return data.data
  },
}

export const billSplitApi = {
  split: async (
    propertyId: number,
    payload: { period?: 'current_month' | 'projected'; mode?: 'by_usage' | 'equal_people'; people_count?: number; room_people?: Record<string, number> },
  ): Promise<import('@/lib/types').BillSplitResult> => {
    const { data } = await api.post<{ data: import('@/lib/types').BillSplitResult }>(`/properties/${propertyId}/bill-split`, payload)
    return data.data
  },
  exportCsv: async (propertyId: number, params: Record<string, string | number>): Promise<void> => {
    const response = await api.get(`/properties/${propertyId}/bill-split/export`, { params, responseType: 'blob' })
    const url = URL.createObjectURL(response.data as Blob)
    const link = document.createElement('a')
    link.href = url
    link.download = `bill-split-${propertyId}.csv`
    link.click()
    URL.revokeObjectURL(url)
  },
}
