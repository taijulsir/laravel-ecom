import type { ReactNode } from 'react'
import { Navigate, Outlet, useLocation } from 'react-router'
import { Empty, LoadError, Loading } from '@/components/states'
import type { Permission } from '@/lib/types'
import { useMe, usePermissions } from './use-auth'

export function RequireAuth() {
  const meQuery = useMe()
  const location = useLocation()

  if (meQuery.isPending) return <Loading />
  if (meQuery.data === undefined) {
    return <LoadError error={meQuery.error} onRetry={meQuery.refetch} />
  }
  if (meQuery.data === null) {
    return <Navigate to="/login" replace state={{ from: location.pathname + location.search }} />
  }

  return <Outlet />
}

export function GuestOnly() {
  const meQuery = useMe()
  const location = useLocation()

  if (meQuery.isPending) return <Loading />
  if (meQuery.data === undefined) {
    return <LoadError error={meQuery.error} onRetry={meQuery.refetch} />
  }
  if (meQuery.data === null) return <Outlet />

  let destination = '/'
  if (meQuery.data.permissions.includes('admin.access')) destination = '/admin'
  if (location.state?.from) destination = location.state.from

  return <Navigate to={destination} replace />
}

interface RequirePermissionProps {
  anyOf: Permission[]
  children: ReactNode
}

export function RequirePermission({ anyOf, children }: RequirePermissionProps) {
  const can = usePermissions()

  if (!anyOf.some(can)) {
    return <Empty title="Not authorized">You do not have permission to view this page.</Empty>
  }

  return children
}
