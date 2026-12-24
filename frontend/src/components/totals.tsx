import { formatMoney } from '@/lib/format'

interface TotalsProps {
  subtotalCents: number
  shippingCents: number
  totalCents: number
}

export function Totals({ subtotalCents, shippingCents, totalCents }: TotalsProps) {
  return (
    <dl className="grid grid-cols-[1fr_auto] gap-x-6 gap-y-1">
      <dt>Subtotal</dt>
      <dd className="text-right">{formatMoney(subtotalCents)}</dd>
      <dt>Shipping</dt>
      <dd className="text-right">{formatMoney(shippingCents)}</dd>
      <dt className="font-semibold">Total</dt>
      <dd className="text-right font-semibold">{formatMoney(totalCents)}</dd>
    </dl>
  )
}
