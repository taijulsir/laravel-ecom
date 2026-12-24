import type { ShippingAddress } from '@/lib/types'

export function AddressLines({ address }: { address: ShippingAddress }) {
  const street = [address.line1, address.line2].filter(Boolean).join(', ')
  const region = [address.city, address.state, address.postal_code, address.country]
    .filter(Boolean)
    .join(', ')

  return (
    <address className="text-sm not-italic">
      {address.recipient_name}
      <br />
      {street}
      <br />
      {region}
      <br />
      {address.phone}
    </address>
  )
}
