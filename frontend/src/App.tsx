import { Navigate, Route, Routes } from 'react-router-dom'
import { lazy, Suspense, type ReactNode } from 'react'
import { useAuthStore } from '@/store/auth'
import { DashboardLayout } from '@/layouts/DashboardLayout'
import { Spinner } from '@/components/ui/Card'
import { ErrorBoundary } from '@/components/ErrorBoundary'

const LoginPage = lazy(() => import('@/features/auth/LoginPage'))
const RegisterPage = lazy(() => import('@/features/auth/RegisterPage'))
const ForgotPasswordPage = lazy(() => import('@/features/auth/ForgotPasswordPage'))
const ResetPasswordPage = lazy(() => import('@/features/auth/ResetPasswordPage'))
const DashboardPage = lazy(() => import('@/features/dashboard/DashboardPage'))
const PropertiesPage = lazy(() => import('@/features/properties/PropertiesPage'))
const PropertyDetailPage = lazy(() => import('@/features/properties/PropertyDetailPage'))
const AlertsPage = lazy(() => import('@/features/alerts/AlertsPage'))
const RecommendationsPage = lazy(() => import('@/features/recommendations/RecommendationsPage'))
const ProfilePage = lazy(() => import('@/features/profile/ProfilePage'))
const AdminAnalyticsPage = lazy(() => import('@/features/admin/AdminAnalyticsPage'))
const AdminUsersPage = lazy(() => import('@/features/admin/AdminUsersPage'))
const AdminPropertiesPage = lazy(() => import('@/features/admin/AdminPropertiesPage'))
const AdminCategoriesPage = lazy(() => import('@/features/admin/AdminCategoriesPage'))
const AdminSettingsPage = lazy(() => import('@/features/admin/AdminSettingsPage'))

function RequireAuth({ children }: { children: ReactNode }) {
  const token = useAuthStore((s) => s.token)
  return token ? children : <Navigate to="/login" replace />
}

function RequireAdmin({ children }: { children: ReactNode }) {
  const token = useAuthStore((s) => s.token)
  const role = useAuthStore((s) => s.user?.role)
  if (!token) return <Navigate to="/login" replace />
  return role === 'admin' ? children : <Navigate to="/dashboard" replace />
}

export default function App() {
  return (
    <ErrorBoundary>
      <Suspense fallback={<Spinner className="min-h-screen" />}>
        <Routes>
      <Route path="/login" element={<LoginPage />} />
      <Route path="/register" element={<RegisterPage />} />
      <Route path="/forgot-password" element={<ForgotPasswordPage />} />
      <Route path="/reset-password" element={<ResetPasswordPage />} />

      <Route
        element={
          <RequireAuth>
            <DashboardLayout />
          </RequireAuth>
        }
      >
        <Route path="/dashboard" element={<DashboardPage />} />
        <Route path="/properties" element={<PropertiesPage />} />
        <Route path="/properties/:id" element={<PropertyDetailPage />} />
        <Route path="/alerts" element={<AlertsPage />} />
        <Route path="/recommendations" element={<RecommendationsPage />} />
        <Route path="/profile" element={<ProfilePage />} />
      </Route>

      <Route
        path="/admin"
        element={
          <RequireAdmin>
            <DashboardLayout isAdminArea />
          </RequireAdmin>
        }
      >
        <Route index element={<Navigate to="analytics" replace />} />
        <Route path="analytics" element={<AdminAnalyticsPage />} />
        <Route path="users" element={<AdminUsersPage />} />
        <Route path="properties" element={<AdminPropertiesPage />} />
        <Route path="categories" element={<AdminCategoriesPage />} />
        <Route path="settings" element={<AdminSettingsPage />} />
      </Route>

        <Route path="*" element={<Navigate to="/dashboard" replace />} />
        </Routes>
      </Suspense>
    </ErrorBoundary>
  )
}
