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

export function TopProductsTable({ products }: { products: DashboardStats['top_products'] }) {
  return (
    <section className="space-y-2">
      <h2 className="font-semibold">Top products</h2>
      {products.length === 0 && <p className="text-sm text-muted-foreground">No sales yet.</p>}
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Product</TableHead>
            <TableHead>SKU</TableHead>
            <TableHead>Sold</TableHead>
            <TableHead>Total</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {products.map((product) => (
            <TableRow key={`${product.sku}-${product.product_name}`}>
              <TableCell>{product.product_name}</TableCell>
              <TableCell>{product.sku}</TableCell>
              <TableCell>{product.quantity}</TableCell>
              <TableCell>{formatMoney(product.total_cents)}</TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </section>
  )
}
