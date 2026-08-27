import { api } from './client'
import type { User } from '@/lib/types'

interface AuthResponse {
  data: User
  token: string
}

export const authApi = {
  login: async (email: string, password: string): Promise<AuthResponse> => {
    const { data } = await api.post<AuthResponse>('/auth/login', { email, password })
    return data
  },

  register: async (payload: {
    name: string
    email: string
    password: string
    password_confirmation: string
  }): Promise<AuthResponse> => {
    const { data } = await api.post<AuthResponse>('/auth/register', payload)
    return data
  },

  me: async (): Promise<User> => {
    const { data } = await api.get<{ data: User }>('/auth/me')
    return data.data
  },

  updateProfile: async (payload: { name: string; email: string }): Promise<User> => {
    const { data } = await api.put<{ data: User }>('/auth/profile', payload)
    return data.data
  },

  updatePassword: async (payload: {
    current_password: string
    password: string
    password_confirmation: string
  }): Promise<{ message: string }> => {
    const { data } = await api.put('/auth/password', payload)
    return data
  },

  forgotPassword: async (email: string): Promise<{ message: string }> => {
    const { data } = await api.post('/auth/forgot-password', { email })
    return data
  },

  resetPassword: async (payload: {
    token: string
    email: string
    password: string
    password_confirmation: string
  }): Promise<{ message: string }> => {
    const { data } = await api.post('/auth/reset-password', payload)
    return data
  },

  logout: async () => {
    await api.post('/auth/logout')
  },
}
