import { AddressLines } from '@/components/address-lines'
import { Totals } from '@/components/totals'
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

export function OrderDetails({ order }: { order: Order }) {
  let paymentText = order.payment_method
  if (order.payment_method === 'cod') paymentText = 'Cash on delivery'

  return (
    <div className="space-y-6">
      <p className="text-sm text-muted-foreground">
        Placed {formatDateTime(order.created_at)} · {paymentText}
      </p>
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Product</TableHead>
            <TableHead>SKU</TableHead>
            <TableHead className="text-right">Price</TableHead>
            <TableHead className="text-right">Quantity</TableHead>
            <TableHead className="text-right">Total</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {order.items?.map((item) => (
            <TableRow key={item.sku}>
              <TableCell>{item.product_name}</TableCell>
              <TableCell>{item.sku}</TableCell>
              <TableCell className="text-right">{formatMoney(item.unit_price_cents)}</TableCell>
              <TableCell className="text-right">{item.quantity}</TableCell>
              <TableCell className="text-right">{formatMoney(item.line_total_cents)}</TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>
      <div className="flex flex-wrap justify-between gap-6">
        <div>
          <h2 className="mb-1 font-semibold">Shipping address</h2>
          <AddressLines address={order.shipping_address} />
        </div>
        <Totals
          subtotalCents={order.subtotal_cents}
          shippingCents={order.shipping_cents}
          totalCents={order.total_cents}
        />
      </div>
    </div>
  )
}
