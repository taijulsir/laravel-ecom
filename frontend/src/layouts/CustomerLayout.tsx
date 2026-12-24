import { Suspense } from 'react'
import { Link, NavLink, Outlet } from 'react-router'
import { Loading } from '@/components/states'
import { Button } from '@/components/ui/button'
import { useMe } from '@/features/auth/use-auth'
import { useCart } from '@/features/cart/use-cart'
import { LogoutButton } from './LogoutButton'

const linkClass = 'rounded-md px-2 py-1 text-sm hover:bg-accent aria-[current=page]:font-semibold'

export function CustomerLayout() {
  const { data: user } = useMe()
  const cart = useCart(Boolean(user))
  const count = cart.data?.data.items.reduce((sum, item) => sum + item.quantity, 0)

  return (
    <div className="min-h-screen">
      <header className="border-b">
        <div className="mx-auto flex max-w-6xl flex-wrap items-center justify-between gap-2 px-4 py-3">
          <Link to="/" className="text-lg font-semibold">
            Shop
          </Link>
          <nav aria-label="Main" className="flex flex-wrap items-center gap-2">
            <NavLink to="/" end className={linkClass}>
              Products
            </NavLink>
            {user && (
              <>
                <NavLink to="/cart" className={linkClass}>
                  Cart{count ? ` (${count})` : ''}
                </NavLink>
                <NavLink to="/orders" className={linkClass}>
                  Orders
                </NavLink>
                <NavLink to="/account" className={linkClass}>
                  Account
                </NavLink>
                {user.permissions.includes('admin.access') && (
                  <NavLink to="/admin" className={linkClass}>
                    Admin
                  </NavLink>
                )}
                <LogoutButton />
              </>
            )}
            {!user && (
              <Button asChild size="sm">
                <Link to="/login">Sign in</Link>
              </Button>
            )}
          </nav>
        </div>
      </header>
      <main className="mx-auto max-w-6xl px-4 py-6">
        <Suspense fallback={<Loading />}>
          <Outlet />
        </Suspense>
      </main>
    </div>
  )
}
