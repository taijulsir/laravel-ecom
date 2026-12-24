import { useQueryClient } from '@tanstack/react-query'
import { useNavigate } from 'react-router'
import { PageHeader } from '@/components/page'
import { Loading } from '@/components/states'
import type { AdminProduct } from '@/lib/types'
import { useCategoryOptions } from '../use-category-options'
import { ProductForm } from './ProductForm'

export function NewProductPage() {
  const categoriesQuery = useCategoryOptions()
  const queryClient = useQueryClient()
  const navigate = useNavigate()

  if (categoriesQuery.isLoading) return <Loading />

  function openProduct(product: AdminProduct) {
    queryClient.setQueryData(['admin', 'products', 'detail', String(product.id)], {
      data: product,
    })
    navigate(`/admin/products/${product.id}`, { replace: true, state: { created: true } })
  }

  return (
    <div className="max-w-3xl space-y-5">
      <PageHeader title="New product" />
      <ProductForm categories={categoriesQuery.data?.data ?? []} onSaved={openProduct} />
    </div>
  )
}
