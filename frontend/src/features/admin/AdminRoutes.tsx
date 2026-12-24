import type { ReactNode } from 'react'
import { Navigate, Route, Routes } from 'react-router'
import { Empty } from '@/components/states'
import { RequireAuth, RequirePermission } from '@/features/auth/guards'
import { usePermissions } from '@/features/auth/use-auth'
import { AdminLayout } from '@/layouts/AdminLayout'
import { ADMIN_NAV } from '@/layouts/admin-nav'
import type { Permission } from '@/lib/types'
import { AuditLogsPage } from './audit/AuditLogsPage'
import { CategoriesPage } from './categories/CategoriesPage'
import { CustomerPage } from './customers/CustomerPage'
import { CustomersPage } from './customers/CustomersPage'
import { DashboardPage } from './dashboard/DashboardPage'
import { AdminOrderPage } from './orders/AdminOrderPage'
import { AdminOrdersPage } from './orders/AdminOrdersPage'
import { AdminProductsPage } from './products/AdminProductsPage'
import { EditProductPage } from './products/EditProductPage'
import { NewProductPage } from './products/NewProductPage'
import { ReportsPage } from './reports/ReportsPage'
import { RolesPage } from './roles/RolesPage'

function AdminHome() {
  const can = usePermissions()
  const firstAllowed = ADMIN_NAV.find((item) => item.anyOf.some(can))

  if (!firstAllowed) return <Empty title="No admin sections are available to your role" />

  return <Navigate to={`/admin/${firstAllowed.path}`} replace />
}

function guard(permissions: Permission[], page: ReactNode) {
  return <RequirePermission anyOf={permissions}>{page}</RequirePermission>
}

export default function AdminRoutes() {
  return (
    <Routes>
      <Route element={<RequireAuth />}>
        <Route element={guard(['admin.access'], <AdminLayout />)}>
          <Route index element={<AdminHome />} />
          <Route path="dashboard" element={guard(['dashboard.view'], <DashboardPage />)} />
          <Route path="products" element={guard(['products.view'], <AdminProductsPage />)} />
          <Route path="products/new" element={guard(['products.create'], <NewProductPage />)} />
          <Route path="products/:id" element={guard(['products.view'], <EditProductPage />)} />
          <Route path="categories" element={guard(['categories.view'], <CategoriesPage />)} />
          <Route path="orders" element={guard(['orders.view'], <AdminOrdersPage />)} />
          <Route path="orders/:id" element={guard(['orders.view'], <AdminOrderPage />)} />
          <Route path="customers" element={guard(['customers.view'], <CustomersPage />)} />
          <Route path="customers/:id" element={guard(['customers.view'], <CustomerPage />)} />
          <Route path="roles" element={guard(['roles.view', 'roles.assign'], <RolesPage />)} />
          <Route path="reports" element={guard(['reports.view'], <ReportsPage />)} />
          <Route path="audit-logs" element={guard(['audit-logs.view'], <AuditLogsPage />)} />
          <Route path="*" element={<Empty title="Page not found" />} />
        </Route>
      </Route>
    </Routes>
  )
}
