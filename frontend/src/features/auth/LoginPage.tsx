import { useState, type FormEvent } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { motion } from 'framer-motion'
import { ArrowRight, Lock, Mail } from 'lucide-react'
import { authApi } from '@/api/auth'
import { apiErrorMessage } from '@/api/client'
import { useAuthStore } from '@/store/auth'
import { Button } from '@/components/ui/Button'
import { AuthField, PasswordToggle } from './AuthField'

export default function LoginPage() {
  const navigate = useNavigate()
  const setSession = useAuthStore((s) => s.setSession)

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [showPassword, setShowPassword] = useState(false)
  const [error, setError] = useState<string | null>(null)
  const [loading, setLoading] = useState(false)

  const onSubmit = async (e: FormEvent) => {
    e.preventDefault()
    setError(null)
    setLoading(true)

    try {
      const res = await authApi.login(email, password)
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
            {/* Logo */}
            <div className="mx-auto mb-6 grid h-14 w-14 place-items-center rounded-2xl border border-cyan-400/30 bg-cyan-400/10 shadow-lg shadow-cyan-400/10">
              <div className="grid h-9 w-9 place-items-center rounded-xl bg-cyan-400/15">
                <span className="text-xl font-bold text-cyan-300">ϟ</span>
              </div>
            </div>

            <p className="text-[11px] font-semibold uppercase tracking-[0.3em] text-cyan-400">
              Welcome back
            </p>

            <h1 className="mt-2 font-display text-3xl font-bold tracking-tight text-white sm:text-4xl">
              Sign in
            </h1>

            <p className="mx-auto mt-2 max-w-sm text-sm leading-6 text-slate-400">
              Pick up right where your energy left off.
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

            {/* Email */}
            <div className="relative">
              <AuthField
                id="login-email"
                label="Email"
                type="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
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
                  id="login-password"
                  label="Password"
                  type={showPassword ? 'text' : 'password'}
                  value={password}
                  onChange={(e) => setPassword(e.target.value)}
                  autoComplete="current-password"
                  required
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

              <div className="mt-2.5 flex justify-end">
                <Link
                  to="/forgot-password"
                  className="text-xs font-medium text-cyan-400 transition hover:text-cyan-300"
                >
                  Forgot password?
                </Link>
              </div>
            </div>

            {/* Submit */}
            <Button
              type="submit"
              loading={loading}
              className="!mt-7 w-full !rounded-xl !bg-cyan-400 !py-3.5 !text-slate-950 shadow-lg shadow-cyan-400/20 transition-all hover:!bg-cyan-300 hover:shadow-cyan-400/30"
            >
              Sign in
              {!loading && <ArrowRight size={16} />}
            </Button>
          </form>

          {/* Divider */}
          <div className="mt-8 flex items-center gap-4">
            <span className="h-px flex-1 bg-white/[0.08]" />
            <span className="text-xs text-slate-500">New here?</span>
            <span className="h-px flex-1 bg-white/[0.08]" />
          </div>

          {/* Register */}
          <Link
            to="/register"
            className="mt-4 flex w-full items-center justify-center rounded-xl border border-white/10 bg-white/[0.02] py-3.5 text-sm font-medium text-slate-300 transition-all hover:border-cyan-400/30 hover:bg-cyan-400/[0.04] hover:text-white"
          >
            Create an account
          </Link>
        </div>
      </motion.div>
    </div>
  )
}