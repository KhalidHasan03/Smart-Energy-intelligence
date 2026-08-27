import { useState } from 'react'
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query'
import { Search, ShieldCheck, User as UserIcon } from 'lucide-react'
import { adminApi } from '@/api/admin'
import { apiErrorMessage } from '@/api/client'
import type { User } from '@/lib/types'
import { Card, Badge, Spinner, PageHeader } from '@/components/ui/Card'
import { Button } from '@/components/ui/Button'
import { Input } from '@/components/ui/Form'

export default function AdminUsersPage() {
  const queryClient = useQueryClient()
  const [search, setSearch] = useState('')
  const [query, setQuery] = useState('')
  const [page, setPage] = useState(1)
  const [editing, setEditing] = useState<User | null>(null)

  const { data, isLoading } = useQuery({
    queryKey: ['admin-users', page, query],
    queryFn: () => adminApi.users({ page, search: query }),
  })

  const update = useMutation({
    mutationFn: ({ id, payload }: { id: number; payload: Record<string, unknown> }) =>
      adminApi.updateUser(id, payload),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['admin-users'] })
      setEditing(null)
    },
  })

  const remove = useMutation({
    mutationFn: (id: number) => adminApi.deleteUser(id),
    onSuccess: () => queryClient.invalidateQueries({ queryKey: ['admin-users'] }),
  })

  return (
    <div>
      <PageHeader title="Users" subtitle="Manage platform accounts and roles." />

      <form
        className="mb-4 flex max-w-md gap-2"
        onSubmit={(e) => {
          e.preventDefault()
          setPage(1)
          setQuery(search)
        }}
      >
        <Input placeholder="Search name or email…" value={search} onChange={(e) => setSearch(e.target.value)} />
        <Button type="submit" variant="secondary">
          <Search size={15} />
        </Button>
      </form>

      <Card>
        {isLoading ? (
          <Spinner />
        ) : (
          <>
            <div className="overflow-x-auto">
              <table className="w-full text-sm">
                <thead>
                  <tr className="border-b border-line text-left text-xs uppercase tracking-wide text-ink3">
                    <th className="px-5 py-3">Name</th>
                    <th className="px-5 py-3">Email</th>
                    <th className="px-5 py-3">Role</th>
                    <th className="px-5 py-3 text-right">Properties</th>
                    <th className="px-5 py-3 text-right">Actions</th>
                  </tr>
                </thead>
                <tbody className="divide-y divide-line">
                  {data?.data.map((u) => (
                    <tr key={u.id}>
                      <td className="px-5 py-3.5 font-medium">{u.name}</td>
                      <td className="px-5 py-3.5 text-ink3">{u.email}</td>
                      <td className="px-5 py-3.5">
                        <Badge color={u.role === 'admin' ? 'purple' : 'gray'}>
                          {u.role === 'admin' && <ShieldCheck size={11} className="mr-1" />}
                          {u.role}
                        </Badge>
                      </td>
                      <td className="px-5 py-3.5 text-right tabular-nums">
                        {(u as User & { properties_count?: number }).properties_count ?? '—'}
                      </td>
                      <td className="px-5 py-3.5">
                        <div className="flex justify-end gap-2">
                          <Button
                            size="sm"
                            variant="secondary"
                            onClick={() =>
                              update.mutate({
                                id: u.id,
                                payload: { role: u.role === 'admin' ? 'user' : 'admin' },
                              })
                            }
                          >
                            {u.role === 'admin' ? 'Demote' : 'Make admin'}
                          </Button>
                          {!editing && (
                            <Button size="sm" variant="ghost" onClick={() => remove.mutate(u.id)}>
                              Delete
                            </Button>
                          )}
                        </div>
                      </td>
                    </tr>
                  ))}
                </tbody>
              </table>
            </div>

            {data?.meta && data.meta.last_page > 1 && (
              <div className="flex items-center justify-between border-t border-line px-5 py-3">
                <span className="text-xs text-ink3">
                  Page {data.meta.current_page} of {data.meta.last_page}
                </span>
                <div className="flex gap-2">
                  <Button size="sm" variant="secondary" disabled={page <= 1} onClick={() => setPage(page - 1)}>
                    Previous
                  </Button>
                  <Button
                    size="sm"
                    variant="secondary"
                    disabled={page >= data.meta.last_page}
                    onClick={() => setPage(page + 1)}
                  >
                    Next
                  </Button>
                </div>
              </div>
            )}
          </>
        )}
      </Card>

      {(update.isError || remove.isError) && (
        <p className="mt-3 text-sm text-red-600">{apiErrorMessage(update.error ?? remove.error)}</p>
      )}

      {/* keep icon imports referenced */}
      <span className="hidden"><UserIcon size={12} /></span>
    </div>
  )
}
