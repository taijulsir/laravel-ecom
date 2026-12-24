import { useState, type FormEvent } from 'react'
import { useMutation, useQueryClient } from '@tanstack/react-query'
import { SelectField, TextareaField, TextField } from '@/components/field'
import { ErrorAlert, SuccessAlert } from '@/components/states'
import { Button } from '@/components/ui/button'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { fieldError } from '@/lib/errors'
import type { AdminProduct, CategorySummary, Data, ProductStatus } from '@/lib/types'
import { buildPayload, toFormValues, type ProductPayload } from './product-form-values'

interface ProductFormProps {
  product?: AdminProduct
  categories: CategorySummary[]
  onSaved: (product: AdminProduct) => void
}

export function ProductForm({ product, categories, onSaved }: ProductFormProps) {
  const can = usePermissions()
  const queryClient = useQueryClient()
  const [form, setForm] = useState(() => toFormValues(product))
  // Compare with what the form was loaded with, so background refetches are never written back.
  const [initial, setInitial] = useState(() => toFormValues(product))
  const [nothingChanged, setNothingChanged] = useState(false)

  const access = {
    details: product ? can('products.update') : can('products.create'),
    price: can('products.update-price'),
    stock: can('products.update-stock'),
    publish: can('products.publish'),
  }
  const canSubmit = access.details || access.price || access.stock || access.publish

  const saveProduct = useMutation({
    mutationFn: (payload: ProductPayload) => {
      if (product) return api.patch<Data<AdminProduct>>(`admin/products/${product.id}`, payload)
      return api.post<Data<AdminProduct>>('admin/products', payload)
    },
    onSuccess: (response) => {
      setForm(toFormValues(response.data))
      setInitial(toFormValues(response.data))
      queryClient.invalidateQueries({ queryKey: ['admin', 'products', 'list'] })
      queryClient.invalidateQueries({ queryKey: ['admin', 'dashboard'] })
      queryClient.invalidateQueries({ queryKey: ['catalog'] })
      onSaved(response.data)
    },
  })

  function handleSubmit(event: FormEvent) {
    event.preventDefault()
    const payload = buildPayload(initial, form, access)
    const isEmpty = Object.keys(payload).length === 0
    setNothingChanged(isEmpty)
    saveProduct.reset()
    if (!isEmpty) saveProduct.mutate(payload)
  }

  return (
    <form
      aria-label="Product details"
      className="grid gap-4 sm:grid-cols-2"
      onSubmit={handleSubmit}
    >
      <div className="space-y-2 sm:col-span-2">
        <ErrorAlert error={saveProduct.error} />
        <SuccessAlert show={saveProduct.isSuccess}>Product saved.</SuccessAlert>
        <SuccessAlert show={nothingChanged}>There are no changes to save.</SuccessAlert>
      </div>
      <TextField
        label="Name"
        required
        maxLength={255}
        disabled={!access.details}
        value={form.name}
        onChange={(event) => setForm({ ...form, name: event.target.value })}
        error={fieldError(saveProduct.error, 'name')}
      />
      <TextField
        label="SKU"
        required
        maxLength={64}
        pattern="[A-Za-z0-9._\-]+"
        disabled={!access.details}
        value={form.sku}
        onChange={(event) => setForm({ ...form, sku: event.target.value })}
        error={fieldError(saveProduct.error, 'sku')}
      />
      <SelectField
        label="Category"
        required
        disabled={!access.details}
        value={form.category_id}
        onChange={(event) => setForm({ ...form, category_id: event.target.value })}
        error={fieldError(saveProduct.error, 'category_id')}
      >
        <option value="">Select a category</option>
        {categories.map((category) => (
          <option key={category.id} value={category.id}>
            {category.name}
          </option>
        ))}
      </SelectField>
      <SelectField
        label="Status"
        disabled={!access.publish}
        value={form.status}
        onChange={(event) => setForm({ ...form, status: event.target.value as ProductStatus })}
        error={fieldError(saveProduct.error, 'status')}
      >
        <option value="draft">Draft</option>
        <option value="published">Published</option>
      </SelectField>
      <TextField
        label="Price"
        type="number"
        min="0"
        step="0.01"
        disabled={!access.price}
        value={form.price}
        onChange={(event) => setForm({ ...form, price: event.target.value })}
        error={fieldError(saveProduct.error, 'price_cents')}
      />
      <TextField
        label="Stock"
        type="number"
        min="0"
        step="1"
        disabled={!access.stock}
        value={form.stock}
        onChange={(event) => setForm({ ...form, stock: event.target.value })}
        error={fieldError(saveProduct.error, 'stock')}
      />
      <TextField
        label="Low stock threshold"
        type="number"
        min="0"
        step="1"
        disabled={!access.stock}
        value={form.low_stock_threshold}
        onChange={(event) => setForm({ ...form, low_stock_threshold: event.target.value })}
        error={fieldError(saveProduct.error, 'low_stock_threshold')}
      />
      <div className="sm:col-span-2">
        <TextareaField
          label="Description"
          required
          rows={6}
          maxLength={10000}
          disabled={!access.details}
          value={form.description}
          onChange={(event) => setForm({ ...form, description: event.target.value })}
          error={fieldError(saveProduct.error, 'description')}
        />
      </div>
      {canSubmit && (
        <div className="sm:col-span-2">
          <Button type="submit" disabled={saveProduct.isPending}>
            {product ? 'Save changes' : 'Create product'}
          </Button>
        </div>
      )}
    </form>
  )
}
