import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { Empty, LoadError, Loading } from '@/components/states'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { Order, Paginated } from '@/lib/types'
import { OrderTable } from './OrderTable'

export function OrdersPage() {
  const params = useListParams()
  const ordersQuery = useQuery({
    queryKey: ['orders', params.page],
    queryFn: () => api.get<Paginated<Order>>('orders', { page: params.page }),
    placeholderData: keepPreviousData,
  })

  if (ordersQuery.isPending) return <Loading />
  if (!ordersQuery.data) {
    return <LoadError error={ordersQuery.error} onRetry={ordersQuery.refetch} />
  }

  const orders = ordersQuery.data.data

  return (
    <div className="space-y-5">
      <PageHeader title="Your orders" />
      {orders.length === 0 && (
        <Empty title="No orders yet">
          <Link to="/" className="text-primary underline">
            Start shopping
          </Link>
        </Empty>
      )}
      {orders.length > 0 && (
        <OrderTable orders={orders} linkTo={(order) => `/orders/${order.number}`} />
      )}
      <Pagination meta={ordersQuery.data.meta} onPage={(page) => params.update({ page })} />
    </div>
  )
}
