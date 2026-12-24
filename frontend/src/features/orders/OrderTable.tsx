import { Link } from 'react-router'
import { StatusBadge } from '@/components/status-badge'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { formatDateTime, formatMoney } from '@/lib/format'
import type { Order } from '@/lib/types'

interface OrderTableProps {
  orders: Order[]
  linkTo?: (order: Order) => string
}

export function OrderTable({ orders, linkTo }: OrderTableProps) {
  const showCustomer = orders.some((order) => order.customer)

  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Order</TableHead>
          <TableHead>Placed</TableHead>
          {showCustomer && <TableHead>Customer</TableHead>}
          <TableHead>Status</TableHead>
          <TableHead className="text-right">Items</TableHead>
          <TableHead className="text-right">Total</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {orders.map((order) => (
          <TableRow key={order.id}>
            <TableCell>
              {linkTo && (
                <Link to={linkTo(order)} className="text-primary underline">
                  {order.number}
                </Link>
              )}
              {!linkTo && order.number}
            </TableCell>
            <TableCell>{formatDateTime(order.created_at)}</TableCell>
            {showCustomer && <TableCell>{order.customer?.email}</TableCell>}
            <TableCell>
              <StatusBadge status={order.status} />
            </TableCell>
            <TableCell className="text-right">{order.items_count}</TableCell>
            <TableCell className="text-right">{formatMoney(order.total_cents)}</TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
