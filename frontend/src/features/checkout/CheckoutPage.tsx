import { Link } from 'react-router'
import { PageHeader } from '@/components/page'
import { Empty, LoadError, Loading } from '@/components/states'
import { useAddresses } from '@/features/account/use-addresses'
import { useCart } from '@/features/cart/use-cart'
import { CheckoutForm } from './CheckoutForm'

export function CheckoutPage() {
  const cartQuery = useCart()
  const addressesQuery = useAddresses()

  if (cartQuery.isPending || addressesQuery.isPending) return <Loading />
  if (!cartQuery.data) return <LoadError error={cartQuery.error} onRetry={cartQuery.refetch} />
  if (!addressesQuery.data) {
    return <LoadError error={addressesQuery.error} onRetry={addressesQuery.refetch} />
  }

  const cart = cartQuery.data.data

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
      <PageHeader title="Checkout" />
      <CheckoutForm cart={cart} addresses={addressesQuery.data.data} />
    </div>
  )
}
