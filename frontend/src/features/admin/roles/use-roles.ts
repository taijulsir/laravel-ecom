import { useQuery } from '@tanstack/react-query'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { Data, Role } from '@/lib/types'

export function useRoles() {
  const can = usePermissions()

  return useQuery({
    queryKey: ['admin', 'roles'],
    queryFn: () => api.get<Data<Role[]>>('admin/roles'),
    enabled: can('roles.view'),
  })
}
