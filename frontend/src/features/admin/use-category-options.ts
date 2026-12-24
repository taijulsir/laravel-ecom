import { useQuery } from '@tanstack/react-query'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { Category, Paginated } from '@/lib/types'

export function useCategoryOptions() {
  const can = usePermissions()

  return useQuery({
    queryKey: ['admin', 'categories', 'options'],
    queryFn: () => api.get<Paginated<Category>>('admin/categories', { per_page: 100 }),
    enabled: can('categories.view'),
  })
}
