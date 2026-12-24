import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { Cart, Data } from '@/lib/types'

export function useCart(enabled = true) {
  return useQuery({
    queryKey: ['cart'],
    queryFn: () => api.get<Data<Cart>>('cart'),
    enabled,
  })
}
