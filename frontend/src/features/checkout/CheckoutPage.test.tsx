import { screen, waitFor } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { Route, Routes } from 'react-router'
import { expect, it } from 'vitest'
import { json, renderWith, stubFetch, userWith } from '@/test/utils'
import { CheckoutPage } from './CheckoutPage'

const cart = {
  items: [
    {
      product_id: 3,
      quantity: 2,
      unit_price_cents: 500,
      line_total_cents: 1000,
      available: true,
      product: { name: 'Mug', slug: 'mug', sku: 'M-1', stock: 9, image_url: null },
    },
  ],
  subtotal_cents: 1000,
  shipping_cents: 500,
  total_cents: 1500,
  currency: 'USD',
}

const address = {
  id: 11,
  recipient_name: 'Jane Doe',
  phone: '1',
  line1: '1 Main',
  line2: null,
  city: 'Town',
  state: null,
  postal_code: '1',
  country: 'US',
  is_default: true,
}

it('shows the server error and retries with the same idempotency key', async () => {
  document.cookie = 'XSRF-TOKEN=t'
  const bodies: Record<string, unknown>[] = []
  stubFetch((url, init) => {
    if (url === '/api/v1/cart') return json({ data: cart })
    if (url === '/api/v1/addresses') return json({ data: [address] })

    bodies.push(JSON.parse(init.body as string))
    if (bodies.length === 1) {
      return json({ message: 'Only 1 Mug left in stock.', code: 'conflict' }, 409)
    }
    return json({ data: { number: 'ORD-1' } }, 201)
  })

  renderWith(
    <Routes>
      <Route path="/checkout" element={<CheckoutPage />} />
      <Route path="/orders/:number" element={<p>Order page</p>} />
    </Routes>,
    { route: '/checkout', user: userWith() },
  )

  const submit = await screen.findByRole('button', { name: 'Place order' })
  await userEvent.click(submit)
  expect(await screen.findByText('Only 1 Mug left in stock.')).toBeInTheDocument()

  await waitFor(() => expect(submit).toBeEnabled())
  await userEvent.click(submit)
  expect(await screen.findByText('Order page')).toBeInTheDocument()

  expect(bodies[0]).toEqual({
    address_id: 11,
    expected_total_cents: 1500,
    idempotency_key: expect.stringMatching(/^[0-9a-f-]{36}$/),
  })
  expect(bodies[1].idempotency_key).toBe(bodies[0].idempotency_key)
})
