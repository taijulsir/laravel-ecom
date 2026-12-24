import { QueryClientProvider } from '@tanstack/react-query'
import { render } from '@testing-library/react'
import type { ReactElement } from 'react'
import { MemoryRouter } from 'react-router'
import { vi } from 'vitest'
import { createQueryClient } from '@/lib/query'
import type { Permission, User } from '@/lib/types'

export function json(body: unknown, status = 200) {
  return new Response(JSON.stringify(body), {
    status,
    headers: { 'Content-Type': 'application/json' },
  })
}

export function stubFetch(handler: (url: string, init: RequestInit) => Response) {
  const fetchMock = vi.fn(async (url: string, init: RequestInit) => handler(url, init))
  vi.stubGlobal('fetch', fetchMock)
  return fetchMock
}

export function userWith(...permissions: Permission[]): User {
  return {
    id: 1,
    name: 'Staff',
    email: 'staff@example.com',
    phone: null,
    roles: [],
    permissions,
  }
}

interface RenderOptions {
  user?: User | null
  route?: string
}

export function renderWith(ui: ReactElement, { user, route = '/' }: RenderOptions = {}) {
  const queryClient = createQueryClient()
  if (user !== undefined) queryClient.setQueryData(['me'], user)

  return render(
    <QueryClientProvider client={queryClient}>
      <MemoryRouter initialEntries={[route]}>{ui}</MemoryRouter>
    </QueryClientProvider>,
  )
}
