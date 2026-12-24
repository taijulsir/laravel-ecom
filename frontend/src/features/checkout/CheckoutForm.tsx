import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { Link, useNavigate } from 'react-router'
import { AddressLines } from '@/components/address-lines'
import { ErrorAlert } from '@/components/states'
import { Totals } from '@/components/totals'
import { Button } from '@/components/ui/button'
import { AddressForm } from '@/features/account/AddressForm'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import { formatMoney } from '@/lib/format'
import type { Address, Cart, Data, Order } from '@/lib/types'

export function CheckoutForm({ cart, addresses }: { cart: Cart; addresses: Address[] }) {
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  // One key per checkout attempt, so a retry can never place a second order.
  const [idempotencyKey] = useState(() => crypto.randomUUID())
  const [selectedId, setSelectedId] = useState<number | null>(null)
  const [isAdding, setIsAdding] = useState(false)

  const defaultAddress = addresses.find((address) => address.is_default) ?? addresses[0]
  const addressId = selectedId ?? defaultAddress?.id
  const hasUnavailableItem = cart.items.some((item) => !item.available)

  const placeOrder = useMutation({
    mutationFn: () =>
      api.post<Data<Order>>('checkout', {
        address_id: addressId,
        idempotency_key: idempotencyKey,
        expected_total_cents: cart.total_cents,
      }),
    onSuccess: (response) => {
      navigate(`/orders/${response.data.number}`, { replace: true, state: { placed: true } })
      queryClient.removeQueries({ queryKey: ['cart'] })
      queryClient.invalidateQueries({ queryKey: ['orders'] })
      queryClient.invalidateQueries({ queryKey: ['catalog'] })
    },
    onError: () => queryClient.invalidateQueries({ queryKey: ['cart'] }),
  })
  const addressError = fieldError(placeOrder.error, 'address_id')

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    placeOrder.mutate()
  }

  return (
    <div className="grid items-start gap-6 lg:grid-cols-[1fr_20rem]">
      <div className="space-y-4">
        <fieldset className="space-y-3">
          <legend className="mb-2 text-lg font-semibold">Shipping address</legend>
          {addresses.length === 0 && (
            <p className="text-sm text-muted-foreground">Add an address to continue.</p>
          )}
          {addresses.map((address) => (
            <label key={address.id} className="flex cursor-pointer gap-3 rounded-lg border p-4">
              <input
                type="radio"
                name="address"
                checked={address.id === addressId}
                onChange={() => setSelectedId(address.id)}
              />
              <AddressLines address={address} />
            </label>
          ))}
        </fieldset>
        {isAdding && (
          <AddressForm
            onSaved={(address) => {
              setSelectedId(address.id)
              setIsAdding(false)
            }}
            onCancel={() => setIsAdding(false)}
          />
        )}
        {!isAdding && (
          <Button variant="outline" onClick={() => setIsAdding(true)}>
            Add new address
          </Button>
        )}
      </div>

      <form
        aria-label="Place order"
        className="space-y-4 rounded-lg border p-4"
        onSubmit={handleSubmit}
      >
        <ul className="space-y-1 text-sm">
          {cart.items.map((item) => (
            <li key={item.product_id} className="flex justify-between gap-3">
              <span>
                {item.product.name} × {item.quantity}
              </span>
              <span>{formatMoney(item.line_total_cents)}</span>
            </li>
          ))}
        </ul>
        <Totals
          subtotalCents={cart.subtotal_cents}
          shippingCents={cart.shipping_cents}
          totalCents={cart.total_cents}
        />
        <p className="text-sm">Payment method: cash on delivery</p>
        <ErrorAlert error={placeOrder.error} />
        {addressError && <p className="text-sm text-destructive">{addressError}</p>}
        {hasUnavailableItem && (
          <p role="alert" className="text-sm text-destructive">
            Some items are unavailable.{' '}
            <Link to="/cart" className="underline">
              Review your cart
            </Link>
          </p>
        )}
        <Button
          type="submit"
          className="w-full"
          disabled={
            !addressId || hasUnavailableItem || placeOrder.isPending || placeOrder.isSuccess
          }
        >
          {placeOrder.isPending ? 'Placing order…' : 'Place order'}
        </Button>
      </form>
    </div>
  )
}
