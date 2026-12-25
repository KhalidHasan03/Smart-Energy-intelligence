import { Component, type ErrorInfo, type ReactNode } from 'react'

type Props = { children: ReactNode }
type State = { hasError: boolean }

export class ErrorBoundary extends Component<Props, State> {
  state: State = { hasError: false }

  static getDerivedStateFromError(): State {
    return { hasError: true }
  }

  componentDidCatch(error: Error, info: ErrorInfo) {
    console.error('UI error boundary caught an error', error, info)
  }

  render() {
    if (this.state.hasError) {
      return (
        <div className="flex min-h-screen items-center justify-center bg-canvas p-6 text-ink">
          <div className="panel max-w-md p-6 text-center">
            <p className="text-xs font-semibold uppercase tracking-[0.14em] text-amber-400">Something went wrong</p>
            <h1 className="mt-2 font-display text-2xl font-bold">This view hit an unexpected error</h1>
            <p className="mt-2 text-sm text-ink2">Reload the page. If it keeps happening, return to the dashboard.</p>
            <div className="mt-5 flex justify-center gap-3">
              <button
                onClick={() => window.location.reload()}
                className="rounded-xl bg-accent-500 px-4 py-2 text-sm font-semibold text-midnight-900"
              >
                Reload
              </button>
              <a href="/dashboard" className="rounded-xl border border-line px-4 py-2 text-sm font-medium text-ink2">
                Go to dashboard
              </a>
            </div>
          </div>
        </div>
      )
    }

    return this.props.children
  }
}
