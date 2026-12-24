import { useQuery } from '@tanstack/react-query'
import { PageHeader } from '@/components/page'
import { LoadError, Loading } from '@/components/states'
import { api } from '@/lib/api'
import { formatMoney } from '@/lib/format'
import type { Data, DashboardStats } from '@/lib/types'
import { LowStockTable } from './LowStockTable'
import { SalesTable } from './SalesTable'
import { StatCard } from './StatCard'
import { StatusTable } from './StatusTable'
import { TopProductsTable } from './TopProductsTable'

export function DashboardPage() {
  const statsQuery = useQuery({
    queryKey: ['admin', 'dashboard'],
    queryFn: () => api.get<Data<DashboardStats>>('admin/dashboard'),
  })

  if (statsQuery.isPending) return <Loading />
  if (!statsQuery.data) return <LoadError error={statsQuery.error} onRetry={statsQuery.refetch} />

  const stats = statsQuery.data.data

  return (
    <div className="space-y-5">
      <PageHeader title="Dashboard" />
      <dl className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <StatCard title="Orders" value={stats.orders_count} />
        <StatCard title="Revenue" value={formatMoney(stats.revenue_cents)} />
        <StatCard title="Customers" value={stats.customers_count} />
        <StatCard title="Products" value={stats.products_count} />
      </dl>
      <div className="grid items-start gap-6 xl:grid-cols-2">
        <StatusTable counts={stats.orders_by_status} />
        <SalesTable days={stats.sales_last_14_days} />
        <LowStockTable products={stats.low_stock} />
        <TopProductsTable products={stats.top_products} />
      </div>
    </div>
  )
}
