import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { BellRing } from 'lucide-react'
import { alertApi } from '@/api/dashboard'
import { Card, Badge, Spinner, EmptyState, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { relativeTime } from '@/lib/format'

export default function AlertsPage() {
  const queryClient = useQueryClient()
  const { data: alerts, isLoading } = useQuery({ queryKey: ['alerts'], queryFn: () => alertApi.list() })

  const invalidate = () => {
    queryClient.invalidateQueries({ queryKey: ['alerts'] })
    queryClient.invalidateQueries({ queryKey: ['dashboard'] })
  }

  const markRead = useMutation({
    mutationFn: (id: number) => alertApi.markRead(id),
    onSuccess: invalidate,
  })

  const markAllRead = useMutation({ mutationFn: alertApi.markAllRead, onSuccess: invalidate })

  if (isLoading) return <Spinner />

  return (
    <div>
      <PageHeader
        title="Alerts"
        subtitle="High consumption and unusual usage notifications."
        action={
          alerts?.some((a) => !a.is_read) ? (
            <Button variant="secondary" size="sm" loading={markAllRead.isPending} onClick={() => markAllRead.mutate()}>
              Mark all read
            </Button>
          ) : undefined
        }
      />

      {!alerts?.length ? (
        <Card>
          <EmptyState
            icon={<BellRing size={44} />}
            title="No alerts"
            description="We'll notify you here when usage spikes or runs unusually high."
          />
        </Card>
      ) : (
        <Card>
          <div className="divide-y divide-line">
            {alerts.map((alert) => (
              <div
                key={alert.id}
                className={
                  alert.is_read
                    ? 'border-l-2 border-transparent px-5 py-4'
                    : 'border-l-2 border-accent-400 bg-accent-400/[0.04] px-5 py-4'
                }
              >
                <div className="flex flex-wrap items-center justify-between gap-2">
                  <div className="flex items-center gap-2">
                    <Badge
                      color={
                        alert.severity === 'critical' ? 'red' : alert.severity === 'warning' ? 'amber' : 'blue'
                      }
                    >
                      {alert.type.replace(/_/g, ' ')}
                    </Badge>
                    {alert.property_name && <span className="text-xs text-ink3">{alert.property_name}</span>}
                  </div>
                  <span className="text-xs text-ink3">{relativeTime(alert.triggered_at)}</span>
                </div>

                <p className="mt-2 text-sm font-semibold text-ink">{alert.title}</p>
                <p className="mt-0.5 text-sm text-ink2">{alert.message}</p>

                {!alert.is_read && (
                  <button
                    onClick={() => markRead.mutate(alert.id)}
                    className="mt-2 text-xs font-medium text-accent-400 hover:text-accent-300"
                  >
                    Mark as read
                  </button>
                )}
              </div>
            ))}
          </div>
        </Card>
      )}
    </div>
  )
}
