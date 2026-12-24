import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { Empty, LoadError, Loading } from '@/components/states'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { Paginated, Report } from '@/lib/types'
import { GenerateReportForm } from './GenerateReportForm'
import { ReportTable } from './ReportTable'

function isUnfinished(report: Report) {
  return report.status === 'pending' || report.status === 'processing'
}

export function ReportsPage() {
  const can = usePermissions()
  const params = useListParams()
  const reportsQuery = useQuery({
    queryKey: ['admin', 'reports', params.page],
    queryFn: () => api.get<Paginated<Report>>('admin/reports', { page: params.page }),
    placeholderData: keepPreviousData,
    refetchInterval: (query) => {
      if (query.state.data?.data.some(isUnfinished)) return 2000
      return false
    },
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Reports" />
      {can('reports.generate') && <GenerateReportForm />}
      {reportsQuery.isPending && <Loading />}
      {reportsQuery.isError && (
        <LoadError error={reportsQuery.error} onRetry={reportsQuery.refetch} />
      )}
      {reportsQuery.data?.data.length === 0 && <Empty title="No reports yet" />}
      {reportsQuery.data && (
        <>
          <ReportTable reports={reportsQuery.data.data} />
          <Pagination meta={reportsQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
