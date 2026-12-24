import { PageHeader } from '@/components/page'
import { usePermissions } from '@/features/auth/use-auth'
import { RoleList } from './RoleList'
import { UserRoles } from './UserRoles'

export function RolesPage() {
  const can = usePermissions()

  return (
    <div className="space-y-8">
      <PageHeader title="Roles" />
      {can('roles.view') && <RoleList />}
      {can('roles.assign') && <UserRoles />}
    </div>
  )
}
