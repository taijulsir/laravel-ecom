import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { formatMoney } from '@/lib/format'
import type { DashboardStats } from '@/lib/types'

export function SalesTable({ days }: { days: DashboardStats['sales_last_14_days'] }) {
  return (
    <section className="space-y-2">
      <h2 className="font-semibold">Sales, last 14 days</h2>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Date</TableHead>
            <TableHead>Orders</TableHead>
            <TableHead>Total</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {days.map((day) => (
            <TableRow key={day.date}>
              <TableCell>{day.date}</TableCell>
              <TableCell>{day.orders}</TableCell>
              <TableCell>{formatMoney(day.total_cents)}</TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </section>
  )
}
