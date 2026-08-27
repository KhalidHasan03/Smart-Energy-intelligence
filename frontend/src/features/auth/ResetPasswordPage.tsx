import { useState, type FormEvent } from 'react'
import { Link, useNavigate, useSearchParams } from 'react-router-dom'
import { KeyRound } from 'lucide-react'
import { authApi } from '@/api/auth'
import { apiErrorMessage } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { AuthField, PasswordToggle } from './AuthField'

export default function ResetPasswordPage() {
  const [params] = useSearchParams()
  const navigate = useNavigate()

  const token = params.get('token') ?? ''
  const email = params.get('email') ?? ''

  const [password, setPassword] = useState('')
  const [confirmation, setConfirmation] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [done, setDone] = useState(false)
  const [loading, setLoading] = useState(false)

  const onSubmit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)

    if (password !== confirmation) {
      setError('Passwords do not match.')
      return
    }

    setLoading(true)
    try {
      await authApi.resetPassword({ token, email, password, password_confirmation: confirmation })
      setDone(true)
      setTimeout(() => navigate('/login'), 2200)
    } catch (err) {
      setError(apiErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  if (!token || !email) {
    return (
      <div>
        <h1 className="font-display text-[24px] font-bold tracking-tight text-white">Invalid reset link</h1>
        <p className="mt-3 text-sm leading-relaxed text-slate-400">
          This link appears incomplete. Request a fresh one from the sign-in page.
        </p>
        <Link
          to="/forgot-password"
          className="mt-7 inline-block rounded-xl border border-white/10 bg-white/[0.03] px-5 py-2.5 text-sm font-medium text-slate-300 transition hover:border-accent-400/40 hover:text-white"
        >
          Request new link →
        </Link>
      </div>
    )
  }

  if (done) {
    return (
      <div className="text-center">
        <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-accent-400/25 bg-accent-400/10 text-accent-400 shadow-glow-sm">
          <KeyRound size={26} />
        </div>
        <h1 className="mt-6 font-display text-[24px] font-bold tracking-tight text-white">Password reset</h1>
        <p className="mt-3 text-sm text-slate-400">Redirecting you to sign in…</p>
      </div>
    )
  }

  return (
    <div>
      <p className="text-[11px] font-semibold uppercase tracking-[0.22em] text-accent-400">Account recovery</p>
      <h1 className="mt-2 font-display text-2xl font-bold tracking-tight text-white">Choose a new password</h1>
      <p className="mt-2 break-all text-sm text-slate-400">
        Resetting for <span className="font-medium text-slate-200">{email}</span>
      </p>

      <form onSubmit={onSubmit} className="mt-7 space-y-3.5">
        {error && (
          <div className="rounded-xl border border-red-400/25 bg-red-400/10 px-4 py-2.5 text-sm text-red-300">{error}</div>
        )}
        <AuthField
          id="np"
          label="New password"
          type={showPassword ? 'text' : 'password'}
          value={password}
          onChange={(e) => setPassword(e.target.value)}
          autoComplete="new-password"
          required
          minLength={8}
          trailing={
            <PasswordToggle visible={showPassword} onToggle={() => setShowPassword((v) => !v)} />
          }
        />
        <AuthField
          id="npc"
          label="Confirm new password"
          type={showPassword ? 'text' : 'password'}
          value={confirmation}
          onChange={(e) => setConfirmation(e.target.value)}
          autoComplete="new-password"
          required
          error={confirmation.length > 0 && confirmation !== password}
        />
        <Button type="submit" loading={loading} className="!mt-6 w-full">
          Reset password
        </Button>
      </form>
    </div>
  )
}
