import { screen } from '@testing-library/react'
import { Route, Routes } from 'react-router'
import { describe, expect, it } from 'vitest'
import { json, renderWith, stubFetch, userWith } from '@/test/utils'
import { RequireAuth, RequirePermission } from './guards'

const routes = (
  <Routes>
    <Route path="/login" element={<p>Login page</p>} />
    <Route element={<RequireAuth />}>
      <Route
        path="/admin"
        element={
          <RequirePermission anyOf={['admin.access']}>
            <p>Admin content</p>
          </RequirePermission>
        }
      />
    </Route>
  </Routes>
)

describe('auth guards', () => {
  it('redirects guests to login', async () => {
    stubFetch(() => json({ message: 'Authentication is required.' }, 401))

    renderWith(routes, { route: '/admin' })

    expect(await screen.findByText('Login page')).toBeInTheDocument()
  })

  it('blocks users without the permission', () => {
    renderWith(routes, { route: '/admin', user: userWith() })

    expect(screen.getByText('Not authorized')).toBeInTheDocument()
    expect(screen.queryByText('Admin content')).not.toBeInTheDocument()
  })

  it('lets permitted users through', () => {
    renderWith(routes, { route: '/admin', user: userWith('admin.access') })

    expect(screen.getByText('Admin content')).toBeInTheDocument()
  })
})
