import { lazy, Suspense } from 'react'
import { Route, Routes } from 'react-router'
import { Loading } from '@/components/states'

const ShopRoutes = lazy(() => import('@/features/ShopRoutes'))
const AdminRoutes = lazy(() => import('@/features/admin/AdminRoutes'))

export function App() {
  return (
    <Suspense fallback={<Loading />}>
      <Routes>
        <Route path="/admin/*" element={<AdminRoutes />} />
        <Route path="/*" element={<ShopRoutes />} />
      </Routes>
    </Suspense>
  )
}
