import { useState } from 'react'
import { useQueryClient } from '@tanstack/react-query'
import { LoadError, Loading } from '@/components/states'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { usePermissions } from '@/features/auth/use-auth'
import type { Role } from '@/lib/types'
import { RoleForm } from './RoleForm'
import { RoleTable } from './RoleTable'
import { useRoles } from './use-roles'

export function RoleList() {
  const can = usePermissions()
  const queryClient = useQueryClient()
  const rolesQuery = useRoles()
  const [isAdding, setIsAdding] = useState(false)
  const [editingRole, setEditingRole] = useState<Role | null>(null)

  function closeDialog() {
    setIsAdding(false)
    setEditingRole(null)
  }

  return (
    <section aria-labelledby="roles-title" className="space-y-3">
      <div className="flex items-center justify-between gap-3">
        <h2 id="roles-title" className="text-lg font-semibold">
          Role definitions
        </h2>
        {can('roles.manage') && <Button onClick={() => setIsAdding(true)}>New role</Button>}
      </div>
      {rolesQuery.isPending && <Loading />}
      {rolesQuery.isError && <LoadError error={rolesQuery.error} onRetry={rolesQuery.refetch} />}
      {rolesQuery.data && <RoleTable roles={rolesQuery.data.data} onEdit={setEditingRole} />}
      <Dialog
        open={isAdding || editingRole !== null}
        onOpenChange={(open) => {
          if (!open) closeDialog()
        }}
      >
        <DialogContent className="max-h-[90vh] overflow-y-auto">
          <DialogHeader>
            <DialogTitle>{editingRole ? 'Edit role' : 'New role'}</DialogTitle>
            <DialogDescription>You can only grant permissions that you hold.</DialogDescription>
          </DialogHeader>
          <RoleForm
            role={editingRole ?? undefined}
            onSaved={async () => {
              await queryClient.invalidateQueries({ queryKey: ['admin'] })
              closeDialog()
            }}
          />
        </DialogContent>
      </Dialog>
    </section>
  )
}
