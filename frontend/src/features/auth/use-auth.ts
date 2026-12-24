import { useQuery, useQueryClient } from '@tanstack/react-query'
import { api, ApiError } from '@/lib/api'
import type { Data, Permission, User } from '@/lib/types'

export function useMe() {
  return useQuery({
    queryKey: ['me'],
    queryFn: async () => {
      try {
        return (await api.get<Data<User>>('auth/me')).data
      } catch (error) {
        if (error instanceof ApiError && error.status === 401) return null
        throw error
      }
    },
    staleTime: 60_000,
  })
}

export function usePermissions() {
  const { data } = useMe()
  return (permission: Permission) => data?.permissions.includes(permission) ?? false
}

export function useSetSession() {
  const client = useQueryClient()

  return (user: User | null) => {
    client.removeQueries({
      predicate: (query) => query.queryKey[0] !== 'me' && query.queryKey[0] !== 'catalog',
    })
    client.setQueryData(['me'], user)
  }
}
