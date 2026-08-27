import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import { ArrowRight, Lock, Mail, User } from 'lucide-react'
import { clsx } from 'clsx'
import { authApi } from '@/api/auth'
import { apiErrorMessage } from '@/api/client'
import { useAuthStore } from '@/store/auth'
import { Button } from '@/components/ui/Button'
import { AuthField, PasswordToggle } from './AuthField'

const strengthOf = (
  password: string,
): { score: number; label: string; color: string } => {
  let score = 0

  if (password.length >= 8) score++
  if (/[A-Z]/.test(password)) score++
  if (/[0-9]/.test(password)) score++
  if (/[^A-Za-z0-9]/.test(password)) score++

  const meta = [
    { label: '', color: '' },
    { label: 'Weak', color: 'bg-red-400' },
    { label: 'Fair', color: 'bg-amber-400' },
    { label: 'Good', color: 'bg-cyan-400' },
    { label: 'Strong', color: 'bg-emerald-400' },
  ]

  return { score, ...meta[score] }
}

export default function RegisterPage() {
  const navigate = useNavigate()
  const setSession = useAuthStore((s) => s.setSession)

  const [form, setForm] = useState({
    name: '',
    email: '',
    password: '',
    passwordConfirmation: '',
  })

  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const pw = strengthOf(form.password)

  const mismatch =
    form.passwordConfirmation.length > 0 &&
    form.passwordConfirmation !== form.password

  const update =
    (key: keyof typeof form) =>
    (e: React.ChangeEvent<HTMLInputElement>) =>
      setForm((f) => ({
        ...f,
        [key]: e.target.value,
      }))

  const onSubmit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)

    if (form.password !== form.passwordConfirmation) {
      setError('Passwords do not match.')
      return
    }

    setLoading(true)

    try {
      const res = await authApi.register({
        name: form.name,
        email: form.email,
        password: form.password,
        password_confirmation: form.passwordConfirmation,
      })

      setSession(res.data, res.token)
      navigate('/dashboard')
    } catch (err) {
      setError(apiErrorMessage(err))
    } finally {
      setLoading(false)
    }
  }

  return (
    <div className="flex min-h-[calc(100vh-2rem)] items-center justify-center px-4 py-10">
      <motion.div
        initial={{ opacity: 0, y: 20, scale: 0.98 }}
        animate={{ opacity: 1, y: 0, scale: 1 }}
        transition={{ duration: 0.45, ease: 'easeOut' }}
        className="relative w-full max-w-xl overflow-hidden rounded-3xl border border-cyan-400/20 bg-slate-950/70 p-7 shadow-2xl shadow-cyan-500/10 backdrop-blur-xl sm:p-10"
      >
        {/* Ambient glow */}
        <div className="pointer-events-none absolute -right-32 -top-32 h-72 w-72 rounded-full bg-cyan-400/10 blur-3xl" />
        <div className="pointer-events-none absolute -bottom-32 -left-32 h-72 w-72 rounded-full bg-blue-500/10 blur-3xl" />

        <div className="relative z-10">
          {/* Header */}
          <motion.div
            initial={{ opacity: 0, y: 8 }}
            animate={{ opacity: 1, y: 0 }}
            transition={{ delay: 0.1 }}
            className="text-center"
          >
            <div className="mx-auto mb-6 grid h-14 w-14 place-items-center rounded-2xl border border-cyan-400/30 bg-cyan-400/10 shadow-lg shadow-cyan-400/10">
              <div className="grid h-9 w-9 place-items-center rounded-xl bg-cyan-400/15">
                <span className="text-xl font-bold text-cyan-300">ϟ</span>
              </div>
            </div>

            <p className="text-[11px] font-semibold uppercase tracking-[0.3em] text-cyan-400">
              Get started
            </p>

            <h1 className="mt-2 font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">
              Create your account
            </h1>

            <p className="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-400">
              Start understanding your energy in minutes.
            </p>
          </motion.div>

          {/* Form */}
          <form onSubmit={onSubmit} className="relative mt-8 space-y-5" autoComplete="on">
            {error && (
              <motion.div
                initial={{ opacity: 0, y: -6 }}
                animate={{ opacity: 1, y: 0 }}
                className="rounded-2xl border border-red-400/25 bg-red-400/10 px-4 py-3 text-center text-sm text-red-300"
              >
                {error}
              </motion.div>
            )}

            {/* Name */}
            <div className="relative">
              <AuthField
                id="reg-name"
                label="Full name"
                value={form.name}
                onChange={update('name')}
                autoComplete="name"
                required
              />

              <User
                size={17}
                className="pointer-events-none absolute right-4 top-[34px] text-slate-500"
              />
            </div>

            {/* Email */}
            <div className="relative">
              <AuthField
                id="reg-email"
                label="Email"
                type="email"
                value={form.email}
                onChange={update('email')}
                autoComplete="email"
                required
              />

              <Mail
                size={17}
                className="pointer-events-none absolute right-4 top-[34px] text-slate-500"
              />
            </div>

            {/* Password */}
            <div>
              <div className="relative">
                <AuthField
                  id="reg-password"
                  label="Password"
                  type={showPassword ? 'text' : 'password'}
                  value={form.password}
                  onChange={update('password')}
                  autoComplete="new-password"
                  required
                  minLength={8}
                  trailing={
                    <PasswordToggle
                      visible={showPassword}
                      onToggle={() => setShowPassword((v) => !v)}
                    />
                  }
                />

                <Lock
                  size={17}
                  className="pointer-events-none absolute right-12 top-[34px] text-slate-500"
                />
              </div>

              {/* Password strength */}
              {form.password.length > 0 && (
                <motion.div
                  initial={{ opacity: 0 }}
                  animate={{ opacity: 1 }}
                  className="mt-2.5 flex items-center gap-3"
                >
                  <div className="flex h-[3px] flex-1 gap-1">
                    {[1, 2, 3, 4].map((i) => (
                      <span
                        key={i}
                        className={clsx(
                          'h-full flex-1 rounded-full transition-colors duration-300',
                          i <= pw.score
                            ? pw.color
                            : 'bg-white/10',
                        )}
                      />
                    ))}
                  </div>

                  <span className="w-14 text-right text-[10px] font-medium uppercase tracking-wider text-slate-500">
                    {pw.label || 'Min 8'}
                  </span>
                </motion.div>
              )}
            </div>

            {/* Confirm password */}
            <div>
              <div className="relative">
                <AuthField
                  id="reg-confirm"
                  label="Confirm password"
                  type={showPassword ? 'text' : 'password'}
                  value={form.passwordConfirmation}
                  onChange={update('passwordConfirmation')}
                  autoComplete="new-password"
                  required
                  error={mismatch}
                />

                <Lock
                  size={17}
                  className="pointer-events-none absolute right-12 top-[34px] text-slate-500"
                />
              </div>

              {mismatch && (
                <p className="mt-2 text-xs text-red-300">
                  Passwords don't match yet.
                </p>
              )}
            </div>

            {/* Submit */}
            <Button
              type="submit"
              loading={loading}
              className="!mt-7 w-full !rounded-xl !bg-cyan-400 !py-3.5 !text-slate-950 shadow-lg shadow-cyan-400/20 transition-all hover:!bg-cyan-300 hover:shadow-cyan-400/30"
            >
              Create account
              {!loading && <ArrowRight size={16} />}
            </Button>
          </form>

          {/* Login */}
          <p className="mt-7 text-center text-sm text-slate-400">
            Already have an account?{' '}
            <Link
              to="/login"
              className="font-medium text-cyan-400 transition hover:text-cyan-300"
            >
              Sign in
            </Link>
          </p>
        </div>
      </motion.div>
    </div>
  )
}