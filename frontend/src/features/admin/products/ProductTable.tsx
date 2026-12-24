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
import { formatMoney } from '@/lib/format'
import type { AdminProduct } from '@/lib/types'

export function ProductTable({ products }: { products: AdminProduct[] }) {
  return (
    <Table>
      <TableHeader>
        <TableRow>
          <TableHead>Name</TableHead>
          <TableHead>SKU</TableHead>
          <TableHead>Category</TableHead>
          <TableHead className="text-right">Price</TableHead>
          <TableHead className="text-right">Stock</TableHead>
          <TableHead>Status</TableHead>
        </TableRow>
      </TableHeader>
      <TableBody>
        {products.map((product) => (
          <TableRow key={product.id}>
            <TableCell>
              <Link to={`/admin/products/${product.id}`} className="text-primary underline">
                {product.name}
              </Link>
            </TableCell>
            <TableCell>{product.sku}</TableCell>
            <TableCell>{product.category.name}</TableCell>
            <TableCell className="text-right">{formatMoney(product.price_cents)}</TableCell>
            <TableCell className="text-right">{product.stock}</TableCell>
            <TableCell>
              <StatusBadge status={product.status} />
            </TableCell>
          </TableRow>
        ))}
      </TableBody>
    </Table>
  )
}
