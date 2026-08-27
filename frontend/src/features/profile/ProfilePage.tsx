import { type FormEvent, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { useMutation } from '@tanstack/react-query'
import { KeyRound, Save, UserCircle2 } from 'lucide-react'
import { authApi } from '@/api/auth'
import { apiErrorMessage } from '@/api/client'
import { useAuthStore } from '@/store/auth'
import { Card, CardHeader, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Field, Input } from '@/components/ui/Form'
import { useToast } from '@/components/ui/toastContext'

export default function ProfilePage() {
  const navigate = useNavigate()
  const { user, setUser, logout } = useAuthStore()
  const toast = useToast()

  // ── profile form ──────────────────────────────────────
  const [profileError, setProfileError] = useState<string | null>(null)
  const updateProfile = useMutation({
    mutationFn: (payload: { name: string; email: string }) => authApi.updateProfile(payload),
    onSuccess: (updated) => {
      setUser(updated)
      setProfileError(null)
      toast.success('Profile updated.')
    },
    onError: (e) => setProfileError(apiErrorMessage(e)),
  })

  const onProfileSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    const fd = new FormData(e.currentTarget)
    updateProfile.mutate({
      name: String(fd.get('name') ?? ''),
      email: String(fd.get('email') ?? ''),
    })
  }

  // ── password form ─────────────────────────────────────
  const [passwordError, setPasswordError] = useState<string | null>(null)
  const changePassword = useMutation({
    mutationFn: (payload: { current_password: string; password: string; password_confirmation: string }) =>
      authApi.updatePassword(payload),
    onSuccess: () => {
      toast.info('Password changed. Please sign in again.')
      setTimeout(() => {
        logout()
        navigate('/login')
      }, 1400)
    },
    onError: (e) => setPasswordError(apiErrorMessage(e)),
  })

  const onPasswordSubmit = (e: FormEvent<HTMLFormElement>) => {
    e.preventDefault()
    setPasswordError(null)
    const form = e.currentTarget
    const fd = new FormData(form)
    if (String(fd.get('new_password')) !== String(fd.get('password_confirmation'))) {
      setPasswordError('New passwords do not match.')
      return
    }
    changePassword.mutate(
      {
        current_password: String(fd.get('current_password') ?? ''),
        password: String(fd.get('new_password') ?? ''),
        password_confirmation: String(fd.get('password_confirmation') ?? ''),
      },
      { onSuccess: () => form.reset() },
    )
  }

  return (
    <div>
      <PageHeader title="Profile & security" subtitle="Manage your account details and credentials." />

      <div className="grid grid-cols-1 gap-6 lg:grid-cols-2">
        <Card>
          <CardHeader title="Account" subtitle="Your public information." />
          <form onSubmit={onProfileSubmit} className="space-y-4 px-6 pb-6 pt-3">
            <div className="flex items-center gap-4">
              <span className="flex h-14 w-14 items-center justify-center rounded-2xl bg-gradient-to-br from-accent-400/30 to-accent-600/10 font-display text-xl font-bold text-accent-300">
                {user?.name.charAt(0).toUpperCase()}
              </span>
              <div>
                <p className="text-sm font-semibold text-ink">{user?.name}</p>
                <p className="flex items-center gap-1.5 text-xs capitalize text-ink3">
                  <UserCircle2 size={12} /> {user?.role}
                </p>
              </div>
            </div>

            {profileError && (
              <div className="rounded-xl border border-red-400/25 bg-red-400/10 px-4 py-2.5 text-sm text-red-400">
                {profileError}
              </div>
            )}

            <Field label="Full name">
              <Input name="name" defaultValue={user?.name} required />
            </Field>
            <Field label="Email">
              <Input name="email" type="email" defaultValue={user?.email} required />
            </Field>
            <Button type="submit" loading={updateProfile.isPending}>
              <Save size={15} /> Save changes
            </Button>
          </form>
        </Card>

        <Card>
          <CardHeader title="Change password" subtitle="You'll be signed out on all devices afterwards." />
          <form onSubmit={onPasswordSubmit} className="space-y-4 px-6 pb-6 pt-3">
            {passwordError && (
              <div className="rounded-xl border border-red-400/25 bg-red-400/10 px-4 py-2.5 text-sm text-red-400">
                {passwordError}
              </div>
            )}
            <Field label="Current password">
              <Input name="current_password" type="password" placeholder="••••••••" required autoComplete="current-password" />
            </Field>
            <Field label="New password" hint="Minimum 8 characters.">
              <Input name="new_password" type="password" placeholder="••••••••" required minLength={8} />
            </Field>
            <Field label="Confirm new password">
              <Input name="password_confirmation" type="password" placeholder="••••••••" required />
            </Field>
            <Button type="submit" variant="soft" loading={changePassword.isPending}>
              <KeyRound size={15} /> Update password
            </Button>
          </form>
        </Card>
      </div>
    </div>
  )
}
