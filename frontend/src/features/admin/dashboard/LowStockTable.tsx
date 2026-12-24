import { Link } from 'react-router'
import {
  Table,
  TableBody,
  TableCell,
  TableHead,
  TableHeader,
  TableRow,
} from '@/components/ui/table'
import { usePermissions } from '@/features/auth/use-auth'
import type { DashboardStats } from '@/lib/types'

export function LowStockTable({ products }: { products: DashboardStats['low_stock'] }) {
  const can = usePermissions()

  return (
    <section className="space-y-2">
      <h2 className="font-semibold">Low stock</h2>
      {products.length === 0 && (
        <p className="text-sm text-muted-foreground">No products are low on stock.</p>
      )}
      <Table>
        <TableHeader>
          <TableRow>
            <TableHead>Product</TableHead>
            <TableHead>SKU</TableHead>
            <TableHead>Stock</TableHead>
            <TableHead>Threshold</TableHead>
          </TableRow>
        </TableHeader>
        <TableBody>
          {products.map((product) => (
            <TableRow key={product.id}>
              <TableCell>
                {can('products.view') && (
                  <Link to={`/admin/products/${product.id}`} className="underline">
                    {product.name}
                  </Link>
                )}
                {!can('products.view') && product.name}
              </TableCell>
              <TableCell>{product.sku}</TableCell>
              <TableCell>{product.stock}</TableCell>
              <TableCell>{product.low_stock_threshold}</TableCell>
            </TableRow>
          ))}
        </TableBody>
      </Table>
    </section>
  )
}
