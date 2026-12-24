export type Permission =
  | 'admin.access'
  | 'dashboard.view'
  | 'categories.view'
  | 'categories.create'
  | 'categories.update'
  | 'categories.delete'
  | 'products.view'
  | 'products.create'
  | 'products.update'
  | 'products.delete'
  | 'products.publish'
  | 'products.update-price'
  | 'products.update-stock'
  | 'product-images.manage'
  | 'customers.view'
  | 'customers.update'
  | 'customers.deactivate'
  | 'orders.view'
  | 'orders.update-status'
  | 'orders.cancel'
  | 'roles.view'
  | 'roles.manage'
  | 'roles.assign'
  | 'reports.view'
  | 'reports.generate'
  | 'reports.download'
  | 'audit-logs.view'

export interface Data<T> {
  data: T
}

export interface PageMeta {
  current_page: number
  last_page: number
  per_page: number
  total: number
  from: number | null
  to: number | null
}

export interface Paginated<T> {
  data: T[]
  meta: PageMeta
}

export interface User {
  id: number
  name: string
  email: string
  phone: string | null
  roles: string[]
  permissions: Permission[]
}

export interface Category {
  id: number
  name: string
  slug: string
  description: string | null
  is_active: boolean
  products_count?: number
}

export interface CategorySummary {
  id: number
  name: string
  slug: string
}

export type ProductStatus = 'draft' | 'published'

export interface ProductImage {
  id: number
  url: string
  position: number
}

export interface Product {
  id: number
  category_id: number
  category: CategorySummary
  name: string
  slug: string
  sku: string
  description: string
  price_cents: number
  stock: number
  in_stock: boolean
  status: ProductStatus
  images: ProductImage[]
  created_at: string
  updated_at: string
}

export interface AdminProduct extends Product {
  low_stock_threshold: number
}

export interface CartItem {
  product_id: number
  quantity: number
  unit_price_cents: number
  line_total_cents: number
  available: boolean
  product: { name: string; slug: string; sku: string; stock: number; image_url: string | null }
}

export interface Cart {
  items: CartItem[]
  subtotal_cents: number
  shipping_cents: number
  total_cents: number
  currency: string
}

export interface ShippingAddress {
  recipient_name: string
  phone: string
  line1: string
  line2: string | null
  city: string
  state: string | null
  postal_code: string
  country: string
}

export interface Address extends ShippingAddress {
  id: number
  is_default: boolean
}

export type OrderStatus =
  'pending' | 'confirmed' | 'processing' | 'shipped' | 'delivered' | 'cancelled'

export const ORDER_STATUSES: OrderStatus[] = [
  'pending',
  'confirmed',
  'processing',
  'shipped',
  'delivered',
  'cancelled',
]

export interface OrderItem {
  product_id: number | null
  product_name: string
  sku: string
  unit_price_cents: number
  quantity: number
  line_total_cents: number
}

export interface Order {
  id: number
  number: string
  status: OrderStatus
  allowed_transitions: OrderStatus[]
  payment_method: string
  subtotal_cents: number
  shipping_cents: number
  total_cents: number
  shipping_address: ShippingAddress
  has_invoice: boolean
  created_at: string
  items_count?: number
  items?: OrderItem[]
  customer?: { id: number; name: string; email: string }
}

export interface Customer {
  id: number
  name: string
  email: string
  phone: string | null
  is_active: boolean
  orders_count: number
  created_at: string
  recent_orders?: Order[]
}

export interface Role {
  id: number
  name: string
  permissions: Permission[]
  users_count: number
  is_system: boolean
}

export interface StaffUser {
  id: number
  name: string
  email: string
  roles: string[]
}

export type ReportType = 'orders' | 'products' | 'customers'

export const REPORT_TYPES: ReportType[] = ['orders', 'products', 'customers']

export interface Report {
  id: number
  type: ReportType
  status: 'pending' | 'processing' | 'completed' | 'failed'
  row_count: number | null
  created_at: string
  completed_at: string | null
  requested_by: { id: number; name: string }
}

export interface AuditLog {
  id: number
  action: string
  subject_type: string
  subject_id: number
  changes: Record<string, unknown> | null
  ip_address: string | null
  created_at: string
  user: { id: number; name: string } | null
}

export interface DashboardStats {
  orders_count: number
  revenue_cents: number
  customers_count: number
  products_count: number
  orders_by_status: Record<OrderStatus, number>
  low_stock: {
    id: number
    name: string
    sku: string
    stock: number
    low_stock_threshold: number
  }[]
  sales_last_14_days: { date: string; orders: number; total_cents: number }[]
  top_products: { product_name: string; sku: string; quantity: number; total_cents: number }[]
}
