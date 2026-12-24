import { useState } from 'react'
import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { Paginated, StaffUser } from '@/lib/types'
import { AssignRolesForm } from './AssignRolesForm'
import { useRoles } from './use-roles'
import { UserTable } from './UserTable'

export function UserRoles() {
  const can = usePermissions()
  const params = useListParams()
  const queryClient = useQueryClient()
  const rolesQuery = useRoles()
  const [editingUser, setEditingUser] = useState<StaffUser | null>(null)
  const search = params.get('q')
  const usersQuery = useQuery({
    queryKey: ['admin', 'users', search, params.page],
    queryFn: () => api.get<Paginated<StaffUser>>('admin/users', { q: search, page: params.page }),
    placeholderData: keepPreviousData,
  })

  return (
    <section aria-labelledby="users-title" className="space-y-3">
      <h2 id="users-title" className="text-lg font-semibold">
        User role assignment
      </h2>
      {!can('roles.view') && (
        <p className="text-sm text-muted-foreground">
          Permission to view roles is required to change assignments.
        </p>
      )}
      <div className="max-w-sm">
        <SearchForm
          key={search}
          label="Search users"
          value={search}
          onSearch={(q) => params.update({ q })}
        />
      </div>
      {usersQuery.isPending && <Loading />}
      {usersQuery.isError && <LoadError error={usersQuery.error} onRetry={usersQuery.refetch} />}
      {usersQuery.data?.data.length === 0 && <Empty title="No users found" />}
      {usersQuery.data && (
        <>
          <UserTable
            users={usersQuery.data.data}
            canEdit={rolesQuery.data !== undefined}
            onEdit={setEditingUser}
          />
          <Pagination meta={usersQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
      <Dialog
        open={editingUser !== null}
        onOpenChange={(open) => {
          if (!open) setEditingUser(null)
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>Roles of {editingUser?.name}</DialogTitle>
            <DialogDescription>
              Roles with permissions you do not hold cannot be changed.
            </DialogDescription>
          </DialogHeader>
          {editingUser && rolesQuery.data && (
            <AssignRolesForm
              user={editingUser}
              roles={rolesQuery.data.data}
              onSaved={async () => {
                await queryClient.invalidateQueries({ queryKey: ['admin'] })
                setEditingUser(null)
              }}
            />
          )}
        </DialogContent>
      </Dialog>
    </section>
  )
}
