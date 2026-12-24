import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { Link } from 'react-router'
import { SelectField } from '@/components/field'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { Button } from '@/components/ui/button'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { AdminProduct, Paginated } from '@/lib/types'
import { useCategoryOptions } from '../use-category-options'
import { ProductTable } from './ProductTable'

export function AdminProductsPage() {
  const can = usePermissions()
  const params = useListParams()
  const categoriesQuery = useCategoryOptions()
  const filters = {
    q: params.get('q'),
    category_id: params.get('category_id'),
    status: params.get('status'),
    sort: params.get('sort') || 'newest',
    page: params.page,
  }
  const productsQuery = useQuery({
    queryKey: ['admin', 'products', 'list', filters],
    queryFn: () => api.get<Paginated<AdminProduct>>('admin/products', filters),
    placeholderData: keepPreviousData,
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Products">
        {can('products.create') && (
          <Button asChild>
            <Link to="/admin/products/new">New product</Link>
          </Button>
        )}
      </PageHeader>
      <div className="flex flex-wrap items-end gap-3">
        <SearchForm
          key={filters.q}
          label="Search products"
          value={filters.q}
          onSearch={(q) => params.update({ q })}
        />
        {categoriesQuery.data && (
          <SelectField
            label="Category"
            value={filters.category_id}
            onChange={(event) => params.update({ category_id: event.target.value })}
          >
            <option value="">All</option>
            {categoriesQuery.data.data.map((category) => (
              <option key={category.id} value={category.id}>
                {category.name}
              </option>
            ))}
          </SelectField>
        )}
        <SelectField
          label="Status"
          value={filters.status}
          onChange={(event) => params.update({ status: event.target.value })}
        >
          <option value="">All</option>
          <option value="draft">Draft</option>
          <option value="published">Published</option>
        </SelectField>
        <SelectField
          label="Sort by"
          value={filters.sort}
          onChange={(event) => params.update({ sort: event.target.value })}
        >
          <option value="newest">Newest</option>
          <option value="name">Name</option>
          <option value="price_asc">Price: low to high</option>
          <option value="price_desc">Price: high to low</option>
        </SelectField>
      </div>
      {productsQuery.isPending && <Loading />}
      {productsQuery.isError && (
        <LoadError error={productsQuery.error} onRetry={productsQuery.refetch} />
      )}
      {productsQuery.data?.data.length === 0 && <Empty title="No products found" />}
      {productsQuery.data && (
        <>
          <ProductTable products={productsQuery.data.data} />
          <Pagination meta={productsQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
