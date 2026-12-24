import type { Permission } from '@/lib/types'

export interface AdminNavItem {
  path: string
  label: string
  anyOf: Permission[]
}

export const ADMIN_NAV: AdminNavItem[] = [
  { path: 'dashboard', label: 'Dashboard', anyOf: ['dashboard.view'] },
  { path: 'products', label: 'Products', anyOf: ['products.view'] },
  { path: 'categories', label: 'Categories', anyOf: ['categories.view'] },
  { path: 'orders', label: 'Orders', anyOf: ['orders.view'] },
  { path: 'customers', label: 'Customers', anyOf: ['customers.view'] },
  { path: 'roles', label: 'Roles', anyOf: ['roles.view', 'roles.assign'] },
  { path: 'reports', label: 'Reports', anyOf: ['reports.view'] },
  { path: 'audit-logs', label: 'Audit log', anyOf: ['audit-logs.view'] },
]
