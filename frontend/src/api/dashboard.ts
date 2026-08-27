import { api } from './client'
import type { Alert, DashboardData } from '@/lib/types'

export const dashboardApi = {
  get: async (): Promise<DashboardData> => (await api.get<DashboardData>('/dashboard')).data,
}

export const alertApi = {
  list: async (unreadOnly = false): Promise<Alert[]> => {
    const { data } = await api.get<{ data: Alert[] }>('/alerts', {
      params: unreadOnly ? { unread: 1 } : undefined,
    })
    return data.data
  },
  markRead: async (id: number): Promise<void> => {
    await api.patch(`/alerts/${id}/read`)
  },
  markAllRead: async (): Promise<void> => {
    await api.post('/alerts/read-all')
  },
}
