import { useState, type FormEvent } from 'react'
import { Link } from 'react-router-dom'
import { MailCheck } from 'lucide-react'
import { authApi } from '@/api/auth'
import { apiErrorMessage } from '@/api/client'
import { Button } from '@/components/ui/Button'
import { AuthField } from './AuthField'

export default function ForgotPasswordPage() {
  const [email, setEmail] = useState('')
  const [sent, setSent] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const onSubmit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)
    setLoading(true)
    try {
      await authApi.forgotPassword(email)
      setSent(true)
    } catch (err) {
      setError(apiErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  if (sent) {
    return (
      <div className="text-center">
        <div className="mx-auto flex h-16 w-16 items-center justify-center rounded-2xl border border-accent-400/25 bg-accent-400/10 text-accent-400 shadow-glow-sm">
          <MailCheck size={26} />
        </div>
        <h1 className="mt-6 font-display text-[24px] font-bold tracking-tight text-white">Check your inbox</h1>
        <p className="mt-3 text-sm leading-relaxed text-slate-400">
          If an account exists for <span className="font-medium text-slate-200">{email}</span>, a password reset link has been
          sent. The link expires shortly for security.
        </p>
        <Link
          to="/login"
          className="mt-8 inline-block rounded-xl border border-white/10 bg-white/[0.03] px-5 py-2.5 text-sm font-medium text-slate-300 transition hover:border-accent-400/40 hover:text-white"
        >
          ← Back to sign in
        </Link>
      </div>
    )
  }

  return (
    <div>
      <p className="text-[11px] font-semibold uppercase tracking-[0.22em] text-accent-400">Account recovery</p>
      <h1 className="mt-2 font-display text-2xl font-bold tracking-tight text-white">Reset your password</h1>
      <p className="mt-2 text-sm leading-relaxed text-slate-400">
        Enter the email linked to your account and we'll send you a reset link.
      </p>

      <form onSubmit={onSubmit} className="mt-7 space-y-4">
        {error && (
          <div className="rounded-xl border border-red-400/25 bg-red-400/10 px-4 py-2.5 text-sm text-red-300">{error}</div>
        )}
        <AuthField
          id="fp-email"
          label="Email"
          type="email"
          value={email}
          onChange={(e) => setEmail(e.target.value)}
          autoComplete="email"
          required
        />
        <Button type="submit" loading={loading} className="w-full">
          Send reset link
        </Button>
      </form>

      <p className="mt-7 text-center text-sm text-slate-400">
        Remembered it?{' '}
        <Link to="/login" className="font-medium text-accent-400 transition hover:text-accent-300">
          Back to sign in
        </Link>
      </p>
    </div>
  )
}
