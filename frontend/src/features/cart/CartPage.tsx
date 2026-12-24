import { Link } from 'react-router'
import { PageHeader } from '@/components/page'
import { Empty, LoadError, Loading } from '@/components/states'
import { Totals } from '@/components/totals'
import { Button } from '@/components/ui/button'
import { CartRow } from './CartRow'
import { useCart } from './use-cart'

export function CartPage() {
  const cartQuery = useCart()

  if (cartQuery.isPending) return <Loading />
  if (!cartQuery.data) return <LoadError error={cartQuery.error} onRetry={cartQuery.refetch} />

  const cart = cartQuery.data.data
  const hasUnavailableItem = cart.items.some((item) => !item.available)

  if (cart.items.length === 0) {
    return (
      <Empty title="Your cart is empty">
        <Link to="/" className="text-primary underline">
          Browse products
        </Link>
      </Empty>
    )
  }

  return (
    <div className="space-y-5">
      <PageHeader title="Your cart" />
      <div className="grid items-start gap-6 lg:grid-cols-[1fr_18rem]">
        <ul className="divide-y rounded-lg border">
          {cart.items.map((item) => (
            <CartRow key={`${item.product_id}-${item.quantity}`} item={item} />
          ))}
        </ul>
        <div className="space-y-4 rounded-lg border p-4">
          <Totals
            subtotalCents={cart.subtotal_cents}
            shippingCents={cart.shipping_cents}
            totalCents={cart.total_cents}
          />
          {hasUnavailableItem && (
            <p role="alert" className="text-sm text-destructive">
              Adjust or remove unavailable items to check out.
            </p>
          )}
          {!hasUnavailableItem && (
            <Button asChild className="w-full">
              <Link to="/checkout">Checkout</Link>
            </Button>
          )}
        </div>
      </div>
    </div>
  )
}
