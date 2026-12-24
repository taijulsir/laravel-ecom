import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link } from 'react-router'
import { ErrorAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { Input } from '@/components/ui/input'
import { ProductPicture } from '@/features/catalog/ProductPicture'
import { api } from '@/lib/api'
import { formatMoney } from '@/lib/format'
import type { CartItem } from '@/lib/types'

export function CartRow({ item }: { item: CartItem }) {
  const queryClient = useQueryClient()
  const [quantity, setQuantity] = useState(String(item.quantity))
  const updateItem = useMutation({
    mutationFn: () => api.patch(`cart/items/${item.product_id}`, { quantity: Number(quantity) }),
    onSettled: () => queryClient.invalidateQueries({ queryKey: ['cart'] }),
  })
  const removeItem = useMutation({
    mutationFn: () => api.delete(`cart/items/${item.product_id}`),
    onSettled: () => queryClient.invalidateQueries({ queryKey: ['cart'] }),
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    updateItem.mutate()
  }

  return (
    <li className="space-y-2 p-4">
      <div className="flex flex-wrap items-center gap-4">
        <div className="w-16">
          <ProductPicture url={item.product.image_url} alt="" />
        </div>
        <div className="min-w-40 flex-1">
          <Link to={`/products/${item.product.slug}`} className="font-medium hover:underline">
            {item.product.name}
          </Link>
          <p className="text-sm text-muted-foreground">{formatMoney(item.unit_price_cents)} each</p>
          {!item.available && (
            <p className="text-sm text-destructive">
              Unavailable in this quantity ({item.product.stock} in stock).
            </p>
          )}
        </div>
        <form className="flex gap-2" onSubmit={handleSubmit}>
          <Input
            className="w-20"
            type="number"
            min={1}
            max={99}
            required
            aria-label={`Quantity of ${item.product.name}`}
            value={quantity}
            onChange={(event) => setQuantity(event.target.value)}
          />
          <Button type="submit" variant="outline" disabled={updateItem.isPending}>
            Update
          </Button>
        </form>
        <p className="w-24 text-right font-medium">{formatMoney(item.line_total_cents)}</p>
        <Button
          variant="ghost"
          size="sm"
          aria-label={`Remove ${item.product.name}`}
          disabled={removeItem.isPending}
          onClick={() => removeItem.mutate()}
        >
          Remove
        </Button>
      </div>
      <ErrorAlert error={updateItem.error} />
      <ErrorAlert error={removeItem.error} />
    </li>
  )
}
