import { useQuery, useQueryClient } from '@tanstack/react-query'
import { useLocation, useNavigate, useParams } from 'react-router'
import { ConfirmButton } from '@/components/confirm-button'
import { PageHeader } from '@/components/page'
import { LoadError, Loading, SuccessAlert } from '@/components/states'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import type { AdminProduct, Data } from '@/lib/types'
import { useCategoryOptions } from '../use-category-options'
import { ProductForm } from './ProductForm'
import { ProductImages } from './ProductImages'

export function EditProductPage() {
  const { id } = useParams()
  const can = usePermissions()
  const queryClient = useQueryClient()
  const navigate = useNavigate()
  const location = useLocation()
  const categoriesQuery = useCategoryOptions()
  const queryKey = ['admin', 'products', 'detail', id]
  const productQuery = useQuery({
    queryKey,
    queryFn: () => api.get<Data<AdminProduct>>(`admin/products/${id}`),
  })

  if (productQuery.isPending || categoriesQuery.isLoading) return <Loading />
  if (!productQuery.data) {
    return <LoadError error={productQuery.error} onRetry={productQuery.refetch} />
  }

  const product = productQuery.data.data

  async function deleteProduct() {
    await api.delete(`admin/products/${product.id}`)
    queryClient.invalidateQueries({ queryKey: ['admin', 'products', 'list'] })
    queryClient.invalidateQueries({ queryKey: ['admin', 'dashboard'] })
    queryClient.invalidateQueries({ queryKey: ['catalog'] })
    navigate('/admin/products', { replace: true })
  }

  return (
    <div className="max-w-3xl space-y-6">
      <PageHeader title={product.name}>
        {can('products.delete') && (
          <ConfirmButton
            title="Delete product?"
            description={`${product.name} will be removed from the catalog.`}
            onConfirm={deleteProduct}
          >
            Delete product
          </ConfirmButton>
        )}
      </PageHeader>
      <SuccessAlert show={location.state?.created === true}>Product created.</SuccessAlert>
      <ProductForm
        key={product.id}
        product={product}
        categories={categoriesQuery.data?.data ?? [product.category]}
        onSaved={(saved) => queryClient.setQueryData(queryKey, { data: saved })}
      />
      <ProductImages product={product} canManage={can('product-images.manage')} />
    </div>
  )
}
