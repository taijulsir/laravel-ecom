import { useQuery } from '@tanstack/react-query'
import { api } from '@/lib/api'
import type { Address, Data } from '@/lib/types'

export function useAddresses() {
  return useQuery({
    queryKey: ['addresses'],
    queryFn: () => api.get<Data<Address[]>>('addresses'),
  })
}
