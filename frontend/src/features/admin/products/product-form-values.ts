import { centsToInput, parseCents } from '@/lib/format'
import type { AdminProduct, ProductStatus } from '@/lib/types'

export interface ProductFormValues {
  category_id: string
  name: string
  sku: string
  description: string
  price: string
  stock: string
  low_stock_threshold: string
  status: ProductStatus
}

export interface ProductPayload {
  category_id?: number | null
  name?: string
  sku?: string
  description?: string
  price_cents?: number | null
  stock?: number | null
  expected_stock?: number | null
  low_stock_threshold?: number | null
  status?: ProductStatus
}

export interface ProductAccess {
  details: boolean
  price: boolean
  stock: boolean
  publish: boolean
}

export function toFormValues(product?: AdminProduct): ProductFormValues {
  if (!product) {
    return {
      category_id: '',
      name: '',
      sku: '',
      description: '',
      price: '',
      stock: '',
      low_stock_threshold: '',
      status: 'draft',
    }
  }

  return {
    category_id: String(product.category_id),
    name: product.name,
    sku: product.sku,
    description: product.description,
    price: centsToInput(product.price_cents),
    stock: String(product.stock),
    low_stock_threshold: String(product.low_stock_threshold),
    status: product.status,
  }
}

function toNumber(value: string) {
  if (value === '') return null
  return Number(value)
}

export function buildPayload(
  initial: ProductFormValues,
  form: ProductFormValues,
  access: ProductAccess,
) {
  const payload: ProductPayload = {}

  if (access.details) {
    if (form.category_id !== initial.category_id) payload.category_id = toNumber(form.category_id)
    if (form.name !== initial.name) payload.name = form.name.trim()
    if (form.sku !== initial.sku) payload.sku = form.sku.trim()
    if (form.description !== initial.description) payload.description = form.description.trim()
  }
  if (access.price && parseCents(form.price) !== parseCents(initial.price)) {
    payload.price_cents = parseCents(form.price)
  }
  if (access.stock) {
    if (form.stock !== initial.stock) {
      payload.stock = toNumber(form.stock)
      // The server rejects the edit if stock changed since the form was loaded.
      if (initial.stock !== '') payload.expected_stock = toNumber(initial.stock)
    }
    if (form.low_stock_threshold !== initial.low_stock_threshold) {
      payload.low_stock_threshold = toNumber(form.low_stock_threshold)
    }
  }
  if (access.publish && form.status !== initial.status) payload.status = form.status

  return payload
}
