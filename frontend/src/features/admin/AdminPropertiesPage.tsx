import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { adminApi } from '@/api/admin'
import { Card, Badge, Spinner, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'

export default function AdminPropertiesPage() {
  const queryClient = useQueryClient()
  const { data, isLoading } = useQuery({
    queryKey: ['admin-properties'],
    queryFn: () => adminApi.properties(),
  })

  const remove = useMutation({
    mutationFn: (id: number) => adminApi.deleteProperty(id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-properties'] }),
  })

  return (
    <div>
      <PageHeader title="All properties" subtitle="Every property registered on the platform." />

      <Card>
        {isLoading ? (
          <Spinner />
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full text-sm">
              <thead>
                <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                  <th className="px-5 py-3">Name</th>
                  <th className="px-5 py-3">Type</th>
                  <th className="px-5 py-3">Owner</th>
                  <th className="px-5 py-3 text-right">Appliances</th>
                  <th className="px-5 py-3 text-right">Status</th>
                  <th className="px-5 py-3 text-right" />
                </tr>
              </thead>
              <tbody className="divide-y divide-line">
                {data?.data.map((p) => {
                  const owner = (p as typeof p & { user?: { name: string; email: string } }).user
                  return (
                    <tr key={p.id}>
                      <td className="px-5 py-3.5 font-medium">{p.name}</td>
                      <td className="px-5 py-3.5 capitalize">{p.type}</td>
                      <td className="px-5 py-3.5 text-ink3">{owner ? `${owner.name} (${owner.email})` : '—'}</td>
                      <td className="px-5 py-3.5 text-right tabular-nums">{p.appliances_count ?? 0}</td>
                      <td className="px-5 py-3.5 text-right">
                        {p.is_active ? <Badge color="green">Active</Badge> : <Badge color="gray">Inactive</Badge>}
                      </td>
                      <td className="px-5 py-3.5 text-right">
                        <Button size="sm" variant="ghost" onClick={() => remove.mutate(p.id)}>
                          Delete
                        </Button>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        )}
      </Card>

      {remove.isError && <p className="mt-3 text-sm text-red-600">Could not delete the property.</p>}
    </div>
  )
}
