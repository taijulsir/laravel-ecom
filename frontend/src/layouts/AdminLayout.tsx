import { Suspense } from 'react'
import { Link, Outlet } from 'react-router'
import { Loading } from '@/components/states'
import { useMe } from '@/features/auth/use-auth'
import { AdminNav } from './AdminNav'
import { LogoutButton } from './LogoutButton'

export function AdminLayout() {
  const { data: user } = useMe()

  return (
    <div className="min-h-screen md:grid md:grid-cols-[13rem_1fr]">
      <aside className="space-y-3 border-b bg-muted p-3 md:border-r md:border-b-0">
        <p className="px-3 text-lg font-semibold">Shop admin</p>
        <AdminNav />
      </aside>
      <div className="min-w-0">
        <header className="flex flex-wrap items-center justify-end gap-3 border-b px-4 py-3 text-sm">
          <span>
            {user?.name} ({user?.roles.join(', ')})
          </span>
          <Link to="/" className="underline">
            Storefront
          </Link>
          <LogoutButton />
        </header>
        <main className="p-4 md:p-6">
          <Suspense fallback={<Loading />}>
            <Outlet />
          </Suspense>
        </main>
      </div>
    </div>
  )
}
