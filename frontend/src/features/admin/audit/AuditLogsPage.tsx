import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { AuditLog, Paginated } from '@/lib/types'
import { AuditLogTable } from './AuditLogTable'

export function AuditLogsPage() {
  const params = useListParams()
  const action = params.get('action')
  const logsQuery = useQuery({
    queryKey: ['admin', 'audit-logs', action, params.page],
    queryFn: () => api.get<Paginated<AuditLog>>('admin/audit-logs', { action, page: params.page }),
    placeholderData: keepPreviousData,
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Audit log" />
      <div className="max-w-sm">
        <SearchForm
          key={action}
          label="Action, for example product.updated"
          value={action}
          onSearch={(value) => params.update({ action: value })}
        />
      </div>
      {logsQuery.isPending && <Loading />}
      {logsQuery.isError && <LoadError error={logsQuery.error} onRetry={logsQuery.refetch} />}
      {logsQuery.data?.data.length === 0 && <Empty title="No audit entries found" />}
      {logsQuery.data && (
        <>
          <AuditLogTable logs={logsQuery.data.data} />
          <Pagination meta={logsQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
