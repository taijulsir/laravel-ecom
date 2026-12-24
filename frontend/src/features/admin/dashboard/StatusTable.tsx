import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { label } from '@/lib/format'
import { ORDER_STATUSES, type DashboardStats } from '@/lib/types'

export function StatusTable({ counts }: { counts: DashboardStats['orders_by_status'] }) {
  return (
    <section className="space-y-2">
      <h2 className="font-semibold">Orders by status</h2>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Status</TableHead>
            <TableHead>Orders</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {ORDER_STATUSES.map((status) => (
            <TableRow key={status}>
              <TableCell>{label(status)}</TableCell>
              <TableCell>{counts[status]}</TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </section>
  )
}
