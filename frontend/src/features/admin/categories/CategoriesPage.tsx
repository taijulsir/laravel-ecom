import { useState } from 'react'
import { keepPreviousData, useQuery, useQueryClient } from '@tanstack/react-query'
import { PageHeader } from '@/components/page'
import { Pagination } from '@/components/pagination'
import { SearchForm } from '@/components/search-form'
import { Empty, LoadError, Loading } from '@/components/states'
import { Button } from '@/components/ui/button'
import {
  Dialog,
  DialogContent,
  DialogDescription,
  DialogHeader,
  DialogTitle,
} from '@/components/ui/dialog'
import { usePermissions } from '@/features/auth/use-auth'
import { api } from '@/lib/api'
import { useListParams } from '@/lib/list-params'
import type { Category, Paginated } from '@/lib/types'
import { CategoryForm } from './CategoryForm'
import { CategoryTable } from './CategoryTable'

export function CategoriesPage() {
  const can = usePermissions()
  const params = useListParams()
  const queryClient = useQueryClient()
  const [isAdding, setIsAdding] = useState(false)
  const [editingCategory, setEditingCategory] = useState<Category | null>(null)
  const search = params.get('q')
  const categoriesQuery = useQuery({
    queryKey: ['admin', 'categories', 'list', search, params.page],
    queryFn: () =>
      api.get<Paginated<Category>>('admin/categories', { q: search, page: params.page }),
    placeholderData: keepPreviousData,
  })

  function refreshCategories() {
    queryClient.invalidateQueries({ queryKey: ['admin', 'categories'] })
    queryClient.invalidateQueries({ queryKey: ['admin', 'products'] })
    queryClient.invalidateQueries({ queryKey: ['catalog'] })
  }

  function closeDialog() {
    setIsAdding(false)
    setEditingCategory(null)
  }

  return (
    <div className="space-y-5">
      <PageHeader title="Categories">
        {can('categories.create') && (
          <Button onClick={() => setIsAdding(true)}>New category</Button>
        )}
      </PageHeader>
      <div className="max-w-sm">
        <SearchForm
          key={search}
          label="Search categories"
          value={search}
          onSearch={(q) => params.update({ q })}
        />
      </div>
      {categoriesQuery.isPending && <Loading />}
      {categoriesQuery.isError && (
        <LoadError error={categoriesQuery.error} onRetry={categoriesQuery.refetch} />
      )}
      {categoriesQuery.data?.data.length === 0 && <Empty title="No categories found" />}
      {categoriesQuery.data && (
        <>
          <CategoryTable
            categories={categoriesQuery.data.data}
            onEdit={setEditingCategory}
            onDeleted={refreshCategories}
          />
          <Pagination meta={categoriesQuery.data.meta} onPage={(page) => params.update({ page })} />
        </>
      )}
      <Dialog
        open={isAdding || editingCategory !== null}
        onOpenChange={(open) => {
          if (!open) closeDialog()
        }}
      >
        <DialogContent>
          <DialogHeader>
            <DialogTitle>{editingCategory ? 'Edit category' : 'New category'}</DialogTitle>
            <DialogDescription>
              Inactive categories are hidden from the storefront.
            </DialogDescription>
          </DialogHeader>
          <CategoryForm
            category={editingCategory ?? undefined}
            onSaved={() => {
              refreshCategories()
              closeDialog()
            }}
          />
        </DialogContent>
      </Dialog>
    </div>
  )
}
