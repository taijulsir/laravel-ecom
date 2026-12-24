import { Link } from 'react-router'
import { Badge } from '@/components/ui/badge'
import { Card, CardContent } from '@/components/ui/card'
import { formatMoney } from '@/lib/format'
import type { Product } from '@/lib/types'
import { ProductPicture } from './ProductPicture'

export function ProductCard({ product }: { product: Product }) {
  return (
    <Card className="h-full py-3">
      <CardContent className="space-y-2 px-3">
        <ProductPicture url={product.images[0]?.url} alt={product.name} />
        <p className="text-xs text-muted-foreground">{product.category.name}</p>
        <h2 className="font-medium">
          <Link to={`/products/${product.slug}`} className="hover:underline">
            {product.name}
          </Link>
        </h2>
        <p className="flex items-center justify-between gap-2">
          <span className="font-semibold">{formatMoney(product.price_cents)}</span>
          {!product.in_stock && <Badge variant="secondary">Out of stock</Badge>}
        </p>
      </CardContent>
    </Card>
  )
}
