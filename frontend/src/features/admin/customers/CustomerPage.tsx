import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useParams } from 'react-router'
import { ConfirmButton } from '@/components/confirm-button'
import { PageHeader } from '@/components/page'
import { Empty, LoadError, Loading } from '@/components/states'
import { Badge } from '@/components/ui/badge'
import { usePermissions } from '@/features/auth/use-auth'
import { OrderTable } from '@/features/orders/OrderTable'
import { api } from '@/lib/api'
import type { Customer, Data, Order } from '@/lib/types'
import { CustomerForm } from './CustomerForm'

export function CustomerPage() {
  const { id } = useParams()
  const can = usePermissions()
  const queryClient = useQueryClient()
  const customerQuery = useQuery({
    queryKey: ['admin', 'customers', 'detail', id],
    queryFn: () => api.get<Data<Customer>>(`admin/customers/${id}`),
  })

  if (customerQuery.isPending) return <Loading />
  if (!customerQuery.data) {
    return <LoadError error={customerQuery.error} onRetry={customerQuery.refetch} />
  }

  const customer = customerQuery.data.data
  const recentOrders = customer.recent_orders ?? []

  async function toggleActive() {
    await api.patch(`admin/customers/${customer.id}/status`, { is_active: !customer.is_active })
    await queryClient.invalidateQueries({ queryKey: ['admin', 'customers'] })
  }

  function orderLink(order: Order) {
    return `/admin/orders/${order.id}`
  }

  let actionLabel = 'Activate'
  let actionDescription = `${customer.email} will be able to use the store again.`
  if (customer.is_active) {
    actionLabel = 'Deactivate'
    actionDescription = `${customer.email} will no longer be able to use the store.`
  }

  return (
    <div className="space-y-6">
      <PageHeader title={customer.name}>
        <div className="flex items-center gap-3">
          <Badge variant={customer.is_active ? 'default' : 'destructive'}>
            {customer.is_active ? 'Active' : 'Deactivated'}
          </Badge>
          {can('customers.deactivate') && (
            <ConfirmButton
              title={`${actionLabel} customer?`}
              description={actionDescription}
              onConfirm={toggleActive}
            >
              {actionLabel}
            </ConfirmButton>
          )}
        </div>
      </PageHeader>
      <p className="text-sm text-muted-foreground">
        {customer.email} · {customer.orders_count} orders
      </p>
      <CustomerForm key={customer.id} customer={customer} />
      <section aria-labelledby="recent-title" className="space-y-3">
        <h2 id="recent-title" className="text-lg font-semibold">
          Recent orders
        </h2>
        {recentOrders.length === 0 && <Empty title="No orders yet" />}
        {recentOrders.length > 0 && (
          <OrderTable orders={recentOrders} linkTo={can('orders.view') ? orderLink : undefined} />
        )}
      </section>
    </div>
  )
}
