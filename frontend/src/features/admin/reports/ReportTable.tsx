import { DownloadButton } from '@/components/download-button'
import { StatusBadge } from '@/components/status-badge'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { usePermissions } from '@/features/auth/use-auth'
import { formatDateTime, label } from '@/lib/format'
import type { Report } from '@/lib/types'

export function ReportTable({ reports }: { reports: Report[] }) {
  const can = usePermissions()

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Type</TableHead>
          <TableHead>Requested</TableHead>
          <TableHead>Requested by</TableHead>
          <TableHead>Status</TableHead>
          <TableHead>Rows</TableHead>
          <TableHead>
            <span className="sr-only">Actions</span>
          </TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {reports.map((report) => (
          <TableRow key={report.id}>
            <TableCell>{label(report.type)}</TableCell>
            <TableCell>{formatDateTime(report.created_at)}</TableCell>
            <TableCell>{report.requested_by.name}</TableCell>
            <TableCell>
              <StatusBadge status={report.status} />
            </TableCell>
            <TableCell>{report.row_count}</TableCell>
            <TableCell>
              {report.status === 'completed' && can('reports.download') && (
                <DownloadButton
                  path={`admin/reports/${report.id}/download`}
                  filename={`${report.type}-report-${report.id}.csv`}
                >
                  Download
                </DownloadButton>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
