import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { SelectField } from '@/components/field'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { OrderTable } from '@/features/orders/OrderTable'
import { api } from '@/lib/api'
import { label } from '@/lib/format'
import { useListParams } from '@/lib/list-params'
import { ORDER_STATUSES, type Order, type Paginated } from '@/lib/types'

export function AdminOrdersPage() {
  const params = useListParams()
  const filters = { q: params.get('q'), status: params.get('status'), page: params.page }
  const ordersQuery = useQuery({
    queryKey: ['admin', 'orders', 'list', filters],
    queryFn: () => api.get<Paginated<Order>>('admin/orders', filters),
    placeholderData: keepPreviousData,
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Orders" />
      <div className="flex flex-wrap items-end gap-3">
        <SearchForm
          key={filters.q}
          label="Order number or email"
          value={filters.q}
          onSearch={(q) => params.update({ q })}
        />
        <SelectField
          label="Status"
          value={filters.status}
          onChange={(event) => params.update({ status: event.target.value })}
        >
          <option value="">All</option>
          {ORDER_STATUSES.map((status) => (
            <option key={status} value={status}>
              {label(status)}
            </option>
          ))}
        </SelectField>
      </div>
      {ordersQuery.isPending && <Loading />}
      {ordersQuery.isError && <LoadError error={ordersQuery.error} onRetry={ordersQuery.refetch} />}
      {ordersQuery.data?.data.length === 0 && <Empty title="No orders found" />}
      {ordersQuery.data && (
        <>
          <OrderTable
            orders={ordersQuery.data.data}
            linkTo={(order) => `/admin/orders/${order.id}`}
          />
          <Pagination meta={ordersQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
