import { keepPreviousData, useQuery } from '@tanstack/react-query'
import { SelectField } from '@/components/field'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { Checkbox } from '@/components/ui/checkbox'
import { Label } from '@/components/ui/label'
import { api } from '@/lib/api'
import { parseCents } from '@/lib/format'
import { useListParams } from '@/lib/list-params'
import type { Category, Data, Paginated, Product } from '@/lib/types'
import { PriceFilter } from './PriceFilter'
import { ProductCard } from './ProductCard'

export function ProductListPage() {
  const params = useListParams()
  const search = params.get('q')
  const category = params.get('category')
  const minPrice = params.get('min_price')
  const maxPrice = params.get('max_price')
  const inStock = params.get('in_stock')
  const sort = params.get('sort') || 'newest'

  const filters = {
    q: search,
    category,
    min_price_cents: parseCents(minPrice),
    max_price_cents: parseCents(maxPrice),
    in_stock: inStock,
    sort,
    page: params.page,
  }
  const productsQuery = useQuery({
    queryKey: ['catalog', 'products', filters],
    queryFn: () => api.get<Paginated<Product>>('products', filters),
    placeholderData: keepPreviousData,
  })
  const categoriesQuery = useQuery({
    queryKey: ['catalog', 'categories'],
    queryFn: () => api.get<Data<Category[]>>('categories'),
  })

  return (
    <div className="space-y-5">
      <PageHeader title="Products">
        <SearchForm
          key={search}
          label="Search products"
          value={search}
          onSearch={(q) => params.update({ q })}
        />
      </PageHeader>

      <div className="flex flex-wrap items-end gap-3">
        <SelectField
          label="Category"
          value={category}
          onChange={(event) => params.update({ category: event.target.value })}
        >
          <option value="">All categories</option>
          {categoriesQuery.data?.data.map((item) => (
            <option key={item.id} value={item.slug}>
              {item.name}
            </option>
          ))}
        </SelectField>
        <PriceFilter
          key={`${minPrice}-${maxPrice}`}
          initialMin={minPrice}
          initialMax={maxPrice}
          onApply={(min, max) => params.update({ min_price: min, max_price: max })}
        />
        <SelectField
          label="Sort by"
          value={sort}
          onChange={(event) => params.update({ sort: event.target.value })}
        >
          <option value="newest">Newest</option>
          <option value="price_asc">Price: low to high</option>
          <option value="price_desc">Price: high to low</option>
          <option value="name">Name</option>
        </SelectField>
        <Label className="h-9">
          <Checkbox
            checked={inStock === '1'}
            onCheckedChange={(checked) => params.update({ in_stock: checked ? '1' : '' })}
          />
          In stock only
        </Label>
      </div>

      {productsQuery.isPending && <Loading />}
      {productsQuery.isError && (
        <LoadError error={productsQuery.error} onRetry={productsQuery.refetch} />
      )}
      {productsQuery.data?.data.length === 0 && (
        <Empty title="No products found">Try changing the search or filters.</Empty>
      )}
      {productsQuery.data && (
        <>
          <ul className="grid gap-4 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-4">
            {productsQuery.data.data.map((product) => (
              <li key={product.id}>
                <ProductCard product={product} />
              </li>
            ))}
          </ul>
          <Pagination meta={productsQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
    </div>
  )
}
