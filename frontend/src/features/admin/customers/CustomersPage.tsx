import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { Customer, Paginated } from '@/lib/types'
import { CustomerTable } from './CustomerTable'

export function CustomersPage() {
  const params = useListParams()
  const search = params.get('q')
  const customersQuery = useQuery({
    queryKey: ['admin', 'customers', 'list', search, params.page],
    queryFn: () =>
      api.get<Paginated<Customer>>('admin/customers', { q: search, page: params.page }),
    placeholderData: keepPreviousData,
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Customers" />
      <div className="max-w-sm">
        <SearchForm
          key={search}
          label="Name or email"
          value={search}
          onSearch={(q) => params.update({ q })}
        />
      </div>
      {customersQuery.isPending && <Loading />}
      {customersQuery.isError && (
        <LoadError error={customersQuery.error} onRetry={customersQuery.refetch} />
      )}
      {customersQuery.data?.data.length === 0 && <Empty title="No customers found" />}
      {customersQuery.data && (
        <>
          <CustomerTable customers={customersQuery.data.data} />
          <Pagination meta={customersQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
