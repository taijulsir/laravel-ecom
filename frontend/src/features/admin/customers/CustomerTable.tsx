import { Link } from 'react-router'
import { Badge } from '@/components/ui/badge'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { formatDateTime } from '@/lib/format'
import type { Customer } from '@/lib/types'

export function CustomerTable({ customers }: { customers: Customer[] }) {
  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Name</TableHead>
          <TableHead>Email</TableHead>
          <TableHead>Orders</TableHead>
          <TableHead>Joined</TableHead>
          <TableHead>State</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {customers.map((customer) => (
          <TableRow key={customer.id}>
            <TableCell>
              <Link to={`/admin/customers/${customer.id}`} className="text-primary underline">
                {customer.name}
              </Link>
            </TableCell>
            <TableCell>{customer.email}</TableCell>
            <TableCell>{customer.orders_count}</TableCell>
            <TableCell>{formatDateTime(customer.created_at)}</TableCell>
            <TableCell>
              <Badge variant={customer.is_active ? 'default' : 'destructive'}>
                {customer.is_active ? 'Active' : 'Deactivated'}
              </Badge>
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
