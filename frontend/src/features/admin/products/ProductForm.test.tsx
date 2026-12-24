import { screen } from '@testing-library/react'
import userEvent from '@testing-library/user-event'
import { expect, it, vi } from 'vitest'
import type { AdminProduct } from '@/lib/types'
import { json, renderWith, stubFetch, userWith } from '@/test/utils'
import { ProductForm } from './ProductForm'

const product: AdminProduct = {
  id: 7,
  category_id: 1,
  category: { id: 1, name: 'Books', slug: 'books' },
  name: 'Atlas',
  slug: 'atlas',
  sku: 'BK-1',
  description: 'Maps',
  price_cents: 1999,
  stock: 4,
  low_stock_threshold: 2,
  in_stock: true,
  status: 'draft',
  images: [],
  created_at: '2026-01-01T00:00:00Z',
  updated_at: '2026-01-01T00:00:00Z',
}

it('enables permitted fields only and sends only what changed', async () => {
  document.cookie = 'XSRF-TOKEN=t'
  const fetchMock = stubFetch(() => json({ data: { ...product, price_cents: 2450 } }))
  const onSaved = vi.fn()
  renderWith(<ProductForm product={product} categories={[product.category]} onSaved={onSaved} />, {
    user: userWith('products.view', 'products.update-price', 'products.update-stock'),
  })

  for (const name of ['Name', 'SKU', 'Category', 'Status', 'Description']) {
    expect(screen.getByLabelText(name)).toBeDisabled()
  }
  const price = screen.getByLabelText('Price')
  await userEvent.clear(price)
  await userEvent.type(price, '24.5')
  await userEvent.click(screen.getByRole('button', { name: 'Save changes' }))

  expect(await screen.findByText('Product saved.')).toBeInTheDocument()
  expect(fetchMock).toHaveBeenCalledTimes(1)
  expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/admin/products/7')
  expect(JSON.parse(fetchMock.mock.calls[0][1].body as string)).toEqual({ price_cents: 2450 })
  expect(onSaved).toHaveBeenCalled()
})

it('offers no submit button to a read-only user', () => {
  renderWith(<ProductForm product={product} categories={[product.category]} onSaved={vi.fn()} />, {
    user: userWith('products.view'),
  })

  expect(screen.queryByRole('button', { name: 'Save changes' })).not.toBeInTheDocument()
})
