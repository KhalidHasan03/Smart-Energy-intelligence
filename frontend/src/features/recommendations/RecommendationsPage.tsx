import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Lightbulb } from 'lucide-react'
import { recommendationApi, propertyApi } from '@/api/energy'
import { Card, Badge, Spinner, EmptyState, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Select } from '@/components/ui/Form'
import { useToast } from '@/components/ui/toastContext'
import { formatKwh } from '@/lib/format'

export default function RecommendationsPage() {
  const toast = useToast()
  const queryClient = useQueryClient()
  const [propertyId, setPropertyId] = useState<number | null>(null)

  const { data: properties } = useQuery({ queryKey: ['properties'], queryFn: propertyApi.list })

  const activePropertyId = propertyId ?? properties?.[0]?.id ?? null

  const { data: recommendations, isLoading } = useQuery({
    queryKey: ['recommendations', activePropertyId],
    queryFn: () => recommendationApi.list(activePropertyId!),
    enabled: activePropertyId !== null,
  })

  const generate = useMutation({
    mutationFn: () => recommendationApi.generate(activePropertyId!),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['recommendations', activePropertyId] }),
  })

  const updateStatus = useMutation({
    mutationFn: ({ id, status }: { id: number; status: string }) =>
      recommendationApi.updateStatus(id, status),
    onSuccess: (_data, variables) => {
      toast.success(variables.status === 'completed' ? 'Marked as completed. Nice work!' : 'Recommendation dismissed.')
      queryClient.invalidateQueries({ queryKey: ['recommendations', activePropertyId] })
      queryClient.invalidateQueries({ queryKey: ['dashboard'] })
    },
  })

  return (
    <div>
      <PageHeader
        title="Energy-saving recommendations"
        subtitle="Personalized tips generated from your appliance usage patterns."
        action={
          activePropertyId && (
            <Button size="sm" loading={generate.isPending} onClick={() => generate.mutate()}>
              Generate new tips
            </Button>
          )
        }
      />

      {properties && properties.length > 1 && (
        <div className="mb-4 max-w-xs">
          <Select
            value={activePropertyId ?? ''}
            onChange={(e) => setPropertyId(Number(e.target.value))}
          >
            {properties.map((p) => (
              <option key={p.id} value={p.id}>
                {p.name}
              </option>
            ))}
          </Select>
        </div>
      )}

      {!properties?.length ? (
        <Card>
          <EmptyState title="Add a property first" description="Recommendations are generated per property." />
        </Card>
      ) : isLoading ? (
        <Spinner />
      ) : !recommendations?.length ? (
        <Card>
          <EmptyState
            icon={<Lightbulb size={44} />}
            title="No recommendations yet"
            description="Generate tips based on your current appliance configuration."
            action={
              <Button onClick={() => generate.mutate()} loading={generate.isPending}>
                Generate now
              </Button>
            }
          />
        </Card>
      ) : (
        <div className="grid grid-cols-1 gap-4 lg:grid-cols-2">
          {recommendations.map((rec) => (
            <Card key={rec.id} className="flex flex-col p-5">
              <div className="flex items-start justify-between gap-3">
                <h3 className="text-sm font-semibold text-ink">{rec.title}</h3>
                <Badge color={rec.priority === 'high' ? 'red' : rec.priority === 'medium' ? 'amber' : 'gray'}>
                  {rec.priority}
                </Badge>
              </div>
              <p className="mt-2 flex-1 text-sm text-ink2">{rec.body}</p>
              <div className="mt-4 flex items-center justify-between border-t border-line pt-3">
                <span className="text-xs font-medium text-green-700">
                  Potential saving: ~{formatKwh(rec.estimated_monthly_savings_kwh, 1)}/month
                </span>
                <div className="flex gap-2">
                  <Button
                    size="sm"
                    variant="ghost"
                    disabled={updateStatus.isPending}
                    onClick={() => updateStatus.mutate({ id: rec.id, status: 'dismissed' })}
                  >
                    Dismiss
                  </Button>
                  <Button
                    size="sm"
                    variant="secondary"
                    disabled={updateStatus.isPending}
                    onClick={() => updateStatus.mutate({ id: rec.id, status: 'completed' })}
                  >
                    Done
                  </Button>
                </div>
              </div>
            </Card>
          ))}
        </div>
      )}
    </div>
  )
}
