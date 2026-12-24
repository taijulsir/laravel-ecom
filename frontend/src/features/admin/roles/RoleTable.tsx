import { useQueryClient } from '@tanstack/react-query'
import { ConfirmButton } from '@/components/confirm-button'
import { Badge } from '@/components/ui/badge'
import { Button } from '@/components/ui/button'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { useMe, usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { Role } from '@/lib/types'

export function RoleTable({ roles, onEdit }: { roles: Role[]; onEdit: (role: Role) => void }) {
  const can = usePermissions()
  const meQuery = useMe()
  const queryClient = useQueryClient()

  function canChange(role: Role) {
    if (!can('roles.manage')) return false
    if (role.name === 'Super Admin') return false
    if (meQuery.data?.roles.includes(role.name)) return false
    return role.permissions.every(can)
  }

  async function deleteRole(id: number) {
    await api.delete(`admin/roles/${id}`)
    await queryClient.invalidateQueries({ queryKey: ['admin'] })
  }

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Role</TableHead>
          <TableHead>Permissions</TableHead>
          <TableHead>Users</TableHead>
          <TableHead>
            <span className="sr-only">Actions</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {roles.map((role) => (
          <TableRow key={role.id}>
            <TableCell>
              {role.name} {role.is_system && <Badge variant="secondary">System</Badge>}
            </TableCell>
            <TableCell className="max-w-md whitespace-normal">
              {role.permissions.join(', ') || 'None'}
            </TableCell>
            <TableCell>{role.users_count}</TableCell>
            <TableCell className="space-x-2 text-right">
              {canChange(role) && (
                <Button
                  variant="outline"
                  size="sm"
                  aria-label={`Edit ${role.name}`}
                  onClick={() => onEdit(role)}
                >
                  Edit
                </Button>
              )}
              {canChange(role) && !role.is_system && (
                <ConfirmButton
                  aria-label={`Delete ${role.name}`}
                  title="Delete role?"
                  description={`${role.name} will be removed from ${role.users_count} users.`}
                  onConfirm={() => deleteRole(role.id)}
                >
                  Delete
                </ConfirmButton>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
