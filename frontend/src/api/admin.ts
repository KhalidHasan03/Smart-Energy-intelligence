import { api } from './client'
import type { AdminAnalytics, ApplianceCategory, Property, User } from '@/lib/types'

type ListResponse<T> = { data: T[] }
type PaginatedResponse<T> = { data: T[]; meta?: { current_page: number; last_page: number; total: number } }

export const adminApi = {
  analytics: async (): Promise<AdminAnalytics> => (await api.get<AdminAnalytics>('/admin/analytics')).data,

  users: async (params?: { page?: number; search?: string; role?: string }): Promise<PaginatedResponse<User>> =>
    (await api.get('/admin/users', { params })).data,

  updateUser: async (id: number, payload: Record<string, unknown>): Promise<User> => {
    const { data } = await api.put<{ data: User }>(`/admin/users/${id}`, payload)
    return data.data
  },

  deleteUser: async (id: number) => {
    await api.delete(`/admin/users/${id}`)
  },

  properties: async (params?: { page?: number; type?: string }): Promise<PaginatedResponse<Property>> =>
    (await api.get('/admin/properties', { params })).data,

  deleteProperty: async (id: number) => {
    await api.delete(`/admin/properties/${id}`)
  },

  categories: async (): Promise<ApplianceCategory[]> => {
    const { data } = await api.get<ListResponse<ApplianceCategory>>('/admin/categories')
    return data.data
  },

  createCategory: async (payload: Record<string, unknown>): Promise<ApplianceCategory> => {
    const { data } = await api.post<{ data: ApplianceCategory }>('/admin/categories', payload)
    return data.data
  },

  updateCategory: async (id: number, payload: Record<string, unknown>): Promise<ApplianceCategory> => {
    const { data } = await api.put<{ data: ApplianceCategory }>(`/admin/categories/${id}`, payload)
    return data.data
  },

  deleteCategory: async (id: number) => {
    await api.delete(`/admin/categories/${id}`)
  },

  settings: async (): Promise<{ settings: Record<string, unknown>; editable_keys: string[] }> =>
    (await api.get('/admin/settings')).data,

  updateSettings: async (settings: Record<string, unknown>): Promise<{ settings: Record<string, unknown> }> => {
    const { data } = await api.put('/admin/settings', { settings })
    return data
  },
}
