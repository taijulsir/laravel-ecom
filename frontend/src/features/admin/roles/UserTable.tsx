import { Button } from '@/components/ui/button'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { useMe } from '@/features/auth/use-auth'
import type { StaffUser } from '@/lib/types'

interface UserTableProps {
  users: StaffUser[]
  canEdit: boolean
  onEdit: (user: StaffUser) => void
}

export function UserTable({ users, canEdit, onEdit }: UserTableProps) {
  const meQuery = useMe()

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Name</TableHead>
          <TableHead>Email</TableHead>
          <TableHead>Roles</TableHead>
          <TableHead>
            <span className="sr-only">Actions</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {users.map((user) => (
          <TableRow key={user.id}>
            <TableCell>{user.name}</TableCell>
            <TableCell>{user.email}</TableCell>
            <TableCell>{user.roles.join(', ') || 'None'}</TableCell>
            <TableCell className="text-right">
              {canEdit && user.id !== meQuery.data?.id && (
                <Button
                  variant="outline"
                  size="sm"
                  aria-label={`Edit roles of ${user.name}`}
                  onClick={() => onEdit(user)}
                >
                  Edit roles
                </Button>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
