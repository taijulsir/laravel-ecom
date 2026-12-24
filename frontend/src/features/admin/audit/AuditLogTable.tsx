import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { formatDateTime } from '@/lib/format'
import type { AuditLog } from '@/lib/types'

export function AuditLogTable({ logs }: { logs: AuditLog[] }) {
  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>When</TableHead>
          <TableHead>User</TableHead>
          <TableHead>Action</TableHead>
          <TableHead>Subject</TableHead>
          <TableHead>IP address</TableHead>
          <TableHead>Changes</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {logs.map((log) => (
          <TableRow key={log.id}>
            <TableCell>{formatDateTime(log.created_at)}</TableCell>
            <TableCell>{log.user?.name ?? 'System'}</TableCell>
            <TableCell>{log.action}</TableCell>
            <TableCell>
              {log.subject_type.split('\\').pop()} #{log.subject_id}
            </TableCell>
            <TableCell>{log.ip_address}</TableCell>
            <TableCell>
              {log.changes && (
                <details>
                  <summary>View</summary>
                  <pre className="max-w-md overflow-auto text-xs">
                    {JSON.stringify(log.changes, null, 2)}
                  </pre>
                </details>
              )}
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
