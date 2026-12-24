import { useQuery } from '@tanstack/react-query'
import { Link, useParams } from 'react-router'
import { DownloadButton } from '@/components/download-button'
import { PageHeader } from '@/components/page'
import { LoadError, Loading } from '@/components/states'
import { StatusBadge } from '@/components/status-badge'
import { usePermissions } from '@/features/auth/use-auth'
import { OrderDetails } from '@/features/orders/OrderDetails'
import { api } from '@/lib/api'
import type { Data, Order } from '@/lib/types'
import { StatusActions } from './StatusActions'

export function AdminOrderPage() {
  const { id } = useParams()
  const can = usePermissions()
  const orderQuery = useQuery({
    queryKey: ['admin', 'orders', 'detail', id],
    queryFn: () => api.get<Data<Order>>(`admin/orders/${id}`),
  })

  if (orderQuery.isPending) return <Loading />
  if (!orderQuery.data) return <LoadError error={orderQuery.error} onRetry={orderQuery.refetch} />

  const order = orderQuery.data.data

  return (
    <div className="space-y-5">
      <PageHeader title={`Order ${order.number}`}>
        <StatusBadge status={order.status} />
      </PageHeader>
      {order.customer && (
        <p>
          Customer:{' '}
          {can('customers.view') && (
            <Link to={`/admin/customers/${order.customer.id}`} className="underline">
              {order.customer.name}
            </Link>
          )}
          {!can('customers.view') && order.customer.name} ({order.customer.email})
        </p>
      )}
      <div className="flex flex-wrap items-start gap-2">
        <StatusActions order={order} />
        {order.has_invoice && (
          <DownloadButton
            path={`admin/orders/${order.id}/invoice`}
            filename={`${order.number}.pdf`}
          >
            Download invoice
          </DownloadButton>
        )}
      </div>
      <OrderDetails order={order} />
    </div>
  )
}
