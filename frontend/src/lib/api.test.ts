import { describe, expect, it } from 'vitest'
import { json, stubFetch } from '@/test/utils'
import { api, ApiError } from './api'

function headersOf(init: RequestInit) {
  return init.headers as Record<string, string>
}

describe('api client', () => {
  it('fetches the CSRF cookie before a mutation and sends the decoded token', async () => {
    const fetchMock = stubFetch((url) => {
      if (url === '/sanctum/csrf-cookie') {
        document.cookie = 'XSRF-TOKEN=abc%3D'
        return new Response(null, { status: 204 })
      }
      return json({ data: 1 }, 201)
    })

    await api.post('cart/items', { quantity: 1 })

    expect(fetchMock.mock.calls.map(([url]) => url)).toEqual([
      '/sanctum/csrf-cookie',
      '/api/v1/cart/items',
    ])
    expect(fetchMock.mock.calls[1][1].credentials).toBe('include')
    expect(headersOf(fetchMock.mock.calls[1][1])['X-XSRF-TOKEN']).toBe('abc=')
  })

  it('refreshes the token and retries once after a 419', async () => {
    document.cookie = 'XSRF-TOKEN=old'
    let attempts = 0
    const fetchMock = stubFetch((url) => {
      if (url === '/sanctum/csrf-cookie') {
        document.cookie = 'XSRF-TOKEN=new'
        return new Response(null, { status: 204 })
      }
      attempts += 1
      if (attempts === 1) return json({}, 419)
      return new Response(null, { status: 204 })
    })

    await expect(api.delete('addresses/1')).resolves.toBeUndefined()
    expect(headersOf(fetchMock.mock.calls[2][1])['X-XSRF-TOKEN']).toBe('new')
  })

  it('normalises validation errors', async () => {
    stubFetch(() =>
      json(
        { message: 'Invalid.', code: 'validation_failed', errors: { email: ['Email is taken.'] } },
        422,
      ),
    )

    const error = await api.get('auth/me').catch((caught: unknown) => caught)

    expect(error).toBeInstanceOf(ApiError)
    expect(error).toMatchObject({
      status: 422,
      code: 'validation_failed',
      errors: { email: ['Email is taken.'] },
    })
  })

  it('normalises network failures', async () => {
    stubFetch(() => {
      throw new TypeError('offline')
    })

    await expect(api.get('products')).rejects.toMatchObject({ status: 0 })
  })

  it('omits empty query parameters', async () => {
    const fetchMock = stubFetch(() => json({ data: [] }))

    await api.get('products', { q: '', page: 2, min_price_cents: null })

    expect(fetchMock.mock.calls[0][0]).toBe('/api/v1/products?page=2')
  })
})
